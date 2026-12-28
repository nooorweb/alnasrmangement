import { cloneElement, useEffect, useRef, useState } from 'react';
import { api, getCachedRecords } from './api';
export function useRecords(path, version = 0, enabled = true) {
  const [state,setState] = useState(() => ({ path, data: enabled ? getCachedRecords(path) : null, error: '' }));
  useEffect(() => {
    let alive = true;
    setState({ path, data: enabled ? getCachedRecords(path) : null, error: '' });
    if (enabled) api(path).then(data => {
      if (alive) setState({ path, data, error: '' });
    }).catch(cause => {
      if (alive) setState({ path, data: null, error: cause.message });
    });
    return () => { alive = false; };
  },[path,version,enabled]);
  return enabled && state.path === path ? state : { data: null, error: '' };
}
export function Field({ label, name, errors = {}, children, ...props }) {
  const accessibility = { id: name, 'aria-labelledby': name+'-label', 'aria-invalid': !!errors[name], 'aria-describedby': errors[name] ? name+'-error' : undefined };
  return <label htmlFor={name} className={'field ' + (props.className || '')}><span id={name+'-label'}>{label}</span>{children ? cloneElement(children,accessibility) : <input name={name} {...props} {...accessibility}/>}{errors[name] && <small className="field-error" id={name+'-error'}>{errors[name][0]}</small>}</label>;
}
export function Alert({ error, message }) { return error ? <div className="alert error" role="alert">{error}</div> : message ? <div className="alert success" role="status">{message}</div> : null; }
export function Table({ columns, rows, render, empty = 'No records yet.' }) {
  const [search,setSearch] = useState(''), [page,setPage] = useState(1);
  const filtered = rows.filter(row => JSON.stringify(row, (key, value) => key === 'photo_url' || key === 'photo' ? undefined : value).toLowerCase().includes(search.toLowerCase()));
  const pages = Math.max(1,Math.ceil(filtered.length / 7));
  const current = Math.min(page,pages);
  return <div className="table-section"><label className="table-search">Search records<input type="search" value={search} onChange={e => { setSearch(e.target.value); setPage(1); }}/></label><p className="table-hint">Swipe the table to see all columns.</p><div className="table-scroll" role="region" aria-label="Records table" tabIndex={0}><table><thead><tr>{columns.map(col => <th key={col}>{col}</th>)}</tr></thead><tbody>{filtered.slice((current-1)*7,current*7).map(render)}{!filtered.length && <tr><td colSpan={columns.length} className="empty">{empty}</td></tr>}</tbody></table></div>{pages > 1 && <div className="pagination"><button disabled={current===1} onClick={() => setPage(current-1)}>Previous</button><span>{current} / {pages}</span><button disabled={current===pages} onClick={() => setPage(current+1)}>Next</button></div>}</div>;
}
export function FormActions({ busy, cancel, label = 'Save changes' }) { return <div className="form-actions"><button className="primary" disabled={busy}>{busy ? 'Saving…' : label}</button>{cancel && <button type="button" onClick={cancel}>Cancel</button>}</div>; }

export function Spinner() { return <div className="screen-spinner" role="status" aria-label="Loading"><span/></div>; }
export function Modal({ children, onClose, label }) {
  const dialog = useRef(null);
  useEffect(() => { const element = dialog.current; element.showModal(); return () => element.close(); }, []);
  return <dialog ref={dialog} className="admin-modal" aria-label={label} onCancel={event => { event.preventDefault(); onClose(); }} onClick={event => { if (event.target === event.currentTarget) onClose(); }}>{children}</dialog>;
}
