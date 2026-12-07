import { Link, NavLink, useLocation } from "react-router";
import Logo from "../Logo";
import menu from "../../../php/config/site-navigation.json";

type Entry = { label: string; url?: string; children?: Entry[] };

function MenuItems({ entries, group }: { entries: Entry[]; group: string }) {
  return entries.map(({ label, url, children }) => {
    if (!children) return <NavLink key={label} to={url!} end>{label}</NavLink>;

    const split = (group === "desktop" || group === "mobile") && !!url;
    const dropdown = (
      <details key={label} className="nav-group" name={group}>
        <summary aria-label={split ? `${label} submenu` : undefined}>{split ? null : label}</summary>
        <div className={label === "Services" ? "nav-panel service-menu" : "nav-panel"}>
          {url && !split && <NavLink to={url} end>{label} overview</NavLink>}
          <MenuItems entries={children} group={group + "-" + label} />
        </div>
      </details>
    );
    return split ? (
      <div className="nav-split" key={label}>
        <NavLink to={url} end>{label}</NavLink>
        {dropdown}
      </div>
    ) : dropdown;
  });
}

export default function Navbar() {
  const location = useLocation();
  return (
    <header className="mast">
        <a className="skip" href="#main">
          Skip to content
        </a>
      <div className="contact-strip">
        <address className="frame">
          <a href="mailto:crystallatticemedia@gmail.com">crystallatticemedia@gmail.com</a>
          <a href="tel:+2348093507355">+234 809 350 7355</a>
        </address>
      </div>
      <div className="frame mast-inner">
        <Link to="/" className="identity">
          <Logo />
          <span>
            Crystal Lattice <b>Media</b>
          </span>
        </Link>
        <nav key={location.key} className="wide-navigation" aria-label="Main navigation"><MenuItems entries={menu} group="desktop" /></nav>
        <Link className="stage-action stage-services desktop-courses" to="/courses">Courses</Link>
        <details className="phone-navigation" key={"phone-" + location.key}
          onKeyDown={(event) => {
            if (event.key === "Escape") {
              event.currentTarget.open = false;
              event.currentTarget.querySelector("summary")?.focus();
            }
          }}>
          <summary aria-label="Main menu"><i aria-hidden="true" /></summary>
          <nav aria-label="Main navigation"><MenuItems entries={menu} group="mobile" /><Link className="stage-action stage-services" to="/courses">Courses</Link></nav>
        </details>
      </div>
    </header>
  );
}
