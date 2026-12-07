export default function Logo({
  className = "",
}: {
  variant?: "light" | "dark";
  className?: string;
}) {
  return (
    <img
      src="/brand/mark.png"
      alt="Crystal Lattice Media"
      className={`brand-logo ${className}`}
    />
  );
}
