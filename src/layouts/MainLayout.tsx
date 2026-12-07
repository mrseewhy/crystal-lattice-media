import { Outlet, ScrollRestoration } from "react-router";
import Navbar from "../components/site/Navbar";
import Footer from "../components/site/Footer";
export default function MainLayout() {
  return (
    <div className="clm">
      <Navbar />
      <main id="main">
        <Outlet />
      </main>
      <Footer />
      <a
        className="whatsapp-float"
        href="https://wa.me/2348093507355?text=Hello%20Crystal%20Lattice%20Media%2C%20I%20have%20an%20enquiry."
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat with Crystal Lattice Media on WhatsApp"
      >
        <img src="/brand/whatsapp.svg" width="32" height="32" alt="" />
      </a>
      <ScrollRestoration />
    </div>
  );
}
