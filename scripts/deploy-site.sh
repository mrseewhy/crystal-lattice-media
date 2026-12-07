#!/usr/bin/env bash
# Install a committed build on the Crystal Lattice cPanel account.
set -euo pipefail
usage() {
  echo "Usage: bash deploy-site.sh test | bash deploy-site.sh main TESTED_COMMIT" >&2
  exit 2
}
account_root=${CLM_ACCOUNT_ROOT:-$HOME}
case "${1:-}" in
  test)
    [[ $# == 1 ]] || usage
    clone=crystal-lattice-media
    domain=new.crystallatticemedia.com
    webroot="$account_root/public_html/$domain"
    ;;
  main)
    [[ $# == 2 && $2 =~ ^[0-9a-f]{40}$ ]] || usage
    clone=crystal-lattice-media-live
    domain=crystallatticemedia.com
    webroot="$account_root/public_html"
    ;;
  *) usage ;;
esac
repo="$account_root/repositories/$clone"
cd "$repo"
[[ -d "$webroot" ]] || { echo "Missing document root: $webroot" >&2; exit 1; }
[[ $(git symbolic-ref --short HEAD) == main ]] || { echo "Select the main branch first." >&2; exit 1; }
if ! git diff --quiet || ! git diff --cached --quiet; then
  echo "The hosting clone has edited tracked files. Review them before deploying." >&2
  exit 1
fi
for tool in php git rsync tar; do command -v "$tool" >/dev/null; done
lock="$repo/.git/clm-deploy.lock"
mkdir "$lock" || { echo "Another deployment may be running: $lock" >&2; exit 1; }
work=''
cleanup() {
  if [[ -n $work ]]; then rm -rf -- "$work"; fi
  rmdir "$lock"
}
trap cleanup EXIT
work=$(mktemp -d "$account_root/.clm-release.XXXXXX")
git fetch origin refs/heads/main
latest=$(git rev-parse FETCH_HEAD)
commit=${2:-$latest}
git merge-base --is-ancestor HEAD "$commit" && git merge-base --is-ancestor "$commit" "$latest" || {
  echo "The requested commit cannot fast-forward this clone on origin/main." >&2; exit 1;
}
if [[ $1 == main ]]; then
  tested="$account_root/repositories/crystal-lattice-media/.git/clm-deployed"
  [[ -f "$tested" && $(cat "$tested") == "$commit" ]] || {
    echo "Use the full commit printed by the last successful test-site deployment." >&2; exit 1;
  }
fi

# Check config before touching the live files. Never print database credentials.
php -r '
  [$script,$root,$domain] = $argv;
  if (!is_file("php/config.php")) { fwrite(STDERR,"Missing database settings.\n"); exit(1); }
  $paths=require "php/paths.config.php"; $auth=require "php/auth.config.php";
  if (realpath($paths["public_directory"]) !== realpath($root) || rtrim($auth["app_url"],"/") !== "https://".$domain) {
    fwrite(STDERR,"Check public_directory and app_url for this site.\n"); exit(1);
  }
  $db=require "php/db.php"; $db->query("SELECT COUNT(*) FROM posts");
' "$webroot" "$domain"

git archive "$commit" dist | tar -x -C "$work"
build="$work/dist"
# Keep index.html relative to the document root. Only relocate PHP includes.
php -r '
  [$script,$dist,$repo]=$argv;
  foreach (["index.php","api/index.php"] as $file) {
    $path="$dist/$file"; $source=file_get_contents($path);
    $result=preg_replace_callback("~__DIR__\\s*\\.\\s*([\\x22\\x27])/(?:\\.\\./)+php/([^\\x22\\x27]+)\\1~",
      fn($m)=>var_export("$repo/php/".$m[2],true), $source, -1, $count);
    if (!$count || !str_contains($result,"$repo/php/http/security.php")) {
      fwrite(STDERR,"Review the backend paths in $file.\n"); exit(1);
    }
    file_put_contents($path,$result);
  }
' "$build" "$repo"
php -l "$build/index.php"
php -l "$build/api/index.php"

# Preserve cPanel directives. Adopt the project's existing unmarked rules on
# the first deployment and replace only our marked section on later runs.
git show HEAD:dist/.htaccess > "$work/previous-rules"
php -r '
  [$script,$root,$dist,$previous]=$argv;
  $path="$root/.htaccess"; $host=is_file($path)?file_get_contents($path):"";
  $host=str_replace("\r\n","\n",$host);
  $rules=trim(file_get_contents("$dist/.htaccess"));
  $start="# BEGIN Crystal Lattice Media"; $end="# END Crystal Lattice Media";
  if (preg_match("/^# BEGIN WordPress\s*$/mi",$host)) {
    fwrite(STDERR,"Back up WordPress and remove its rewrite block at cutover first.\n"); exit(1);
  }
  if (str_contains($host,$start) || str_contains($host,$end)) {
    if (substr_count($host,$start)!==1 || substr_count($host,$end)!==1 || strpos($host,$start)>strpos($host,$end)) {
      fwrite(STDERR,"Review the incomplete Crystal Lattice rewrite block.\n"); exit(1);
    }
    $host=substr_replace($host,"",strpos($host,$start),strpos($host,$end)+strlen($end)-strpos($host,$start));
  } else {
    foreach (array_unique([$rules,trim(file_get_contents($previous))]) as $old) {
      if ($old!=="") $host=str_replace($old,"",$host);
    }
    if (str_contains($host,"# Hide dotfiles except ACME") || preg_match("~^RewriteRule\\s+\\^\\s+index\\.php~mi",$host)) {
      fwrite(STDERR,"Review the existing catch-all rules in the top-level .htaccess.\n"); exit(1);
    }
  }
  file_put_contents("$dist/.htaccess",ltrim(rtrim($host)."\n\n".$start."\n".$rules."\n".$end."\n"));
' "$webroot" "$build" "$work/previous-rules"

echo "Deploying $commit to $domain"
php php/commands/maintenance.php down
trap 'echo "Deployment interrupted. Check the error before reopening the site." >&2' ERR
git merge --ff-only "$commit"
php php/migrate.php migrate
# No --delete: main shares a parent with preview. Preserve host-only files,
# existing uploads, and old hashed assets needed by already-open pages.
rsync -a --exclude='/uploads/' --exclude='/index.html' "$build/" "$webroot/"
mkdir -p "$webroot/uploads"
rsync -a --ignore-existing --exclude='/.htaccess' "$build/uploads/" "$webroot/uploads/"
rsync -a "$build/uploads/.htaccess" "$webroot/uploads/.htaccess"
rsync -a "$build/index.html" "$webroot/index.html"
php php/commands/maintenance.php up
printf '%s\n' "$commit" > "$repo/.git/clm-deployed"
echo "Deployed to https://$domain"
echo "Release commit: $commit"
