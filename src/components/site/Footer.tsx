export default function Footer() {
  return (
    <footer className="colophon">
      <p className="frame compact-foot">
        © {new Date().getFullYear()}{" "}
        <a href="/" target="_blank" rel="noopener">Crystal Lattice Media</a>. All Rights Reserved! Developed by{" "}
        <a href="https://bigyarddigital.com/" target="_blank" rel="noopener">Bigyard Digital</a>
      </p>
    </footer>
  );
}
