import { useEffect, useRef, useState } from 'react';
import { NavLink, useLocation } from 'react-router-dom';
import { BookOpen, Users, ClipboardList, Home, Receipt, Wallet, BedDouble, UserRound, LogOut, Menu, X, Award } from 'lucide-react';

const navigation = [
  ['Students','/students',Users],['Enrollments','/enrollments',ClipboardList],['Fees','/fees',Wallet],
  ['Certificates','/certificates',Award],
  ['Hostel fees','/hostel',BedDouble],['My profile','/profile',UserRound],
  ['Dashboard','/',Home],['Courses','/courses',BookOpen],['Receipts','/receipts',Receipt],
];
export default function Layout({ user, logout, children, preview = false }) {
  const [open,setOpen] = useState(false);
  const sidebar = useRef(null), toggle = useRef(null);
  const location = useLocation();
  useEffect(() => { setOpen(false); },[location.pathname]);
  useEffect(() => { const escape = e => { if (e.key === 'Escape') setOpen(false); }; window.addEventListener('keydown',escape); return () => window.removeEventListener('keydown',escape); },[]);
  useEffect(() => {
    if (!open) return;
    const previous = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const links = sidebar.current.querySelectorAll('a,button');
    links[0].focus();
    const trap = event => {
      if (event.key !== 'Tab') return;
      const first = links[0], last = links[links.length-1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    const resize = () => { if (window.matchMedia('(min-width:801px)').matches) setOpen(false); };
    document.addEventListener('keydown',trap);
    window.addEventListener('resize',resize);
    return () => { document.body.style.overflow = previous; document.removeEventListener('keydown',trap); window.removeEventListener('resize',resize); toggle.current?.focus(); };
  },[open]);
  return <div className="app-shell">
    <a className="skip-link" href="#main">Skip to content</a>
    {open && <button className="sidebar-shade" aria-label="Close navigation" onClick={() => setOpen(false)}/>}
    <aside ref={sidebar} id="admin-navigation" className={'sidebar ' + (open ? 'is-open' : '')} aria-label="Admin navigation">
      <button className="sidebar-close" aria-label="Close navigation" onClick={() => setOpen(false)}><X aria-hidden="true"/></button>
      <NavLink to="/" className="brand"><img src={import.meta.env.BASE_URL + 'logo.png'} width="144" height="96" alt="Al-Nasr English Language Academy"/><span>Academy administration</span></NavLink>
      <nav aria-label="Academy modules" tabIndex={0}>{navigation.map(([name,href,Icon]) => <NavLink key={href} to={href} end={href === '/' || href === '/certificates'}><Icon size={19} aria-hidden="true"/><span>{name}</span></NavLink>)}</nav>
      <div className="sidebar-bottom"><span>{user.name}</span>{!preview && <button onClick={logout}><LogOut size={18} aria-hidden="true"/>Sign out</button>}</div>
    </aside>
    <div className="workspace"><header className="topbar"><button ref={toggle} className="mobile-toggle" onClick={() => setOpen(!open)} aria-controls="admin-navigation" aria-expanded={open} aria-label={open ? 'Close navigation' : 'Open navigation'}>{open ? <X/> : <Menu/>}</button><span>Al-Nasr · Chakdara</span><a href={import.meta.env.VITE_WEBSITE_URL || 'https://alnasrenglishacademy.com'} target="_blank" rel="noreferrer">View website ↗</a></header>
      <main id="main" tabIndex="-1">{preview && <div className="alert" role="status">Preview mode — sample records only. Changes are not saved.</div>}{children}</main><footer className="app-footer">Al-Nasr English Language Academy, Chakdara</footer>
    </div>
  </div>;
}
