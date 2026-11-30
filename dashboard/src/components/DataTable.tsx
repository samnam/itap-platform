import type { ReactNode } from 'react';

export interface Column<T> {
  key: string;
  header: string;
  cell: (row: T) => ReactNode;
  numeric?: boolean;
  actions?: boolean;
}

/**
 * Table at ≥ md; below md each row becomes a list item (title, subtitle, trailing).
 * Numeric columns are end-aligned with tabular figures in both directions.
 */
export function DataTable<T>({ rows, columns, rowKey, caption, mobile, onRowClick }: {
  rows: T[];
  columns: Column<T>[];
  rowKey: (row: T) => string | number;
  caption: string;
  mobile?: (row: T) => { title: ReactNode; subtitle?: ReactNode; lead?: ReactNode; trail?: ReactNode };
  onRowClick?: (row: T) => void;
}) {
  return (
    <>
      <div className={`dash-table-wrap${mobile ? ' has-list' : ''}`}>
        <table className="dash-table">
          <caption className="it-sr">{caption}</caption>
          <thead>
            <tr>{columns.map((c) => <th key={c.key} scope="col" className={c.numeric ? 'is-num' : c.actions ? 'is-actions' : undefined}>{c.header}</th>)}</tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={rowKey(r)} className={onRowClick ? 'is-clickable' : undefined}
                onClick={onRowClick ? (e) => { if (!(e.target as HTMLElement).closest('button, a, input, select')) onRowClick(r); } : undefined}>
                {columns.map((c) => <td key={c.key} className={c.numeric ? 'is-num it-num' : c.actions ? 'is-actions' : undefined}>{c.cell(r)}</td>)}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {mobile && (
        <ul className="dash-table-list it-list-plain" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
          {rows.map((r) => {
            const m = mobile(r);
            return (
              <li key={rowKey(r)} className="it-li" onClick={onRowClick ? () => onRowClick(r) : undefined} style={onRowClick ? { cursor: 'pointer' } : undefined}>
                {m.lead}
                <div className="it-li-body" style={{ flex: 1, minWidth: 0 }}>
                  <div className="it-li-title">{m.title}</div>
                  {m.subtitle && <div className="it-li-sub">{m.subtitle}</div>}
                </div>
                {m.trail && <div className="it-li-trail">{m.trail}</div>}
              </li>
            );
          })}
        </ul>
      )}
    </>
  );
}
