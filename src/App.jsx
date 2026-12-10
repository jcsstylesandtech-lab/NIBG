import { useEffect, useState } from "react";
import { Header, Footer } from "./components/Layout.jsx";
import Home from "./pages/Home.jsx";
import About from "./pages/About.jsx";
import Services from "./pages/Services.jsx";
import Membership from "./pages/Membership.jsx";
import Events from "./pages/Events.jsx";
import Impact from "./pages/Impact.jsx";
import Contact from "./pages/Contact.jsx";
import Privacy from "./pages/Privacy.jsx";
import Terms from "./pages/Terms.jsx";
import { startSmoothScroll, startScrollFx, scrollToTop } from "./motion.js";
import { CookieBanner } from "./components/Consent.jsx";

// Clean page addresses (/about, /services …). The server sends every
// address to index.html (public/.htaccess on cPanel, 404.html on GitHub
// Pages), and this reads the page name from the path.
const ROUTES = {
  home: { title: "Home", Page: Home },
  about: { title: "About", Page: About },
  services: { title: "Services", Page: Services },
  membership: { title: "Membership", Page: Membership },
  events: { title: "Events", Page: Events },
  impact: { title: "Impact", Page: Impact },
  contact: { title: "Contact", Page: Contact },
  privacy: { title: "Privacy policy", Page: Privacy },
  terms: { title: "Terms and conditions", Page: Terms },
};
const BASE = import.meta.env.BASE_URL;   // "/" on the domain, "/NIBG/" on GitHub Pages

const readRoute = () => {
  const path = decodeURIComponent(window.location.pathname);
  const name = (path.startsWith(BASE) ? path.slice(BASE.length) : path).replace(/\/+$/, "").replace(/\.html$/, "");
  return ROUTES[name] ? name : "home";
};

// Old links used #about, #services …; send them to the clean address.
function upgradeHashLink() {
  const h = window.location.hash.slice(1);
  if (ROUTES[h]) history.replaceState(null, "", `${BASE}${h === "home" ? "" : h}`);
  else if (window.location.hash === "#") history.replaceState(null, "", window.location.pathname);
}

// Parts of each section rise in as they enter; anything still hidden after
// a few seconds is shown anyway, so no content depends on the animation.
function useReveal(route) {
  useEffect(() => {
    document.documentElement.classList.add("js");
    const els = [...document.querySelectorAll(".rise:not(.in), .slide:not(.in), .wipe:not(.in)")];
    const io = new IntersectionObserver(
      (entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); }
      }),
      { rootMargin: "0px 0px -6% 0px", threshold: 0.05 }
    );
    els.forEach((el) => io.observe(el));
    const safety = setTimeout(() => els.forEach((el) => el.classList.add("in")), 4000);
    return () => { io.disconnect(); clearTimeout(safety); };
  }, [route]);
}

export default function App() {
  const [route, setRoute] = useState(() => { upgradeHashLink(); return readRoute(); });

  useEffect(() => {
    startSmoothScroll();
    const show = () => { setRoute(readRoute()); scrollToTop({ immediate: true }); };

    // Links to our own pages change the address without reloading the site.
    const onClick = (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = e.target.closest?.("a[href]");
      if (!a || a.target || a.hasAttribute("download")) return;
      const url = new URL(a.href, window.location.href);
      if (url.origin !== window.location.origin || !url.pathname.startsWith(BASE) || url.hash) return;
      if (/\.[a-z0-9]+$/i.test(url.pathname)) return;   // real files (contact.php, images)
      e.preventDefault();
      if (url.pathname !== window.location.pathname) history.pushState(null, "", url.pathname);
      show();
    };
    document.addEventListener("click", onClick);
    window.addEventListener("popstate", show);
    return () => {
      document.removeEventListener("click", onClick);
      window.removeEventListener("popstate", show);
    };
  }, []);

  // Parallax and scroll-scrubbed motion, rebuilt for each page.
  useEffect(() => startScrollFx(), [route]);

  useEffect(() => {
    document.title = route === "home"
      ? "Nigerian Indonesian Business Group"
      : `${ROUTES[route].title} | Nigerian Indonesian Business Group`;
  }, [route]);

  useReveal(route);
  const { Page } = ROUTES[route];

  return (
    <>
      <a href="#main" onClick={(e) => { e.preventDefault(); document.getElementById("main")?.focus(); }}
        className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-3 focus:text-black">
        Skip to content
      </a>
      <Header route={route} />
      <main id="main" tabIndex={-1} className="outline-none">
        <Page key={route} />
      </main>
      <Footer />
      <CookieBanner />
    </>
  );
}
