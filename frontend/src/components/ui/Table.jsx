export default function Table({ columns = [], rows = [], emptyText = 'No data available yet.', rowKey = (row) => row.id }) {
  if (!rows.length) {
    return <p className="surface-muted rounded-xl border border-line p-8 text-center text-sm text-muted">{emptyText}</p>
  }

  return (
    <div className="w-full overflow-x-auto rounded-xl border border-line">
      <table className="w-full min-w-[560px] text-start text-sm">
        <thead className="surface-muted text-xs uppercase tracking-wide text-muted">
          <tr>
            {columns.map((column) => (
              <th key={column.key} className="px-4 py-3 font-semibold">
                {column.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-line">
          {rows.map((row) => (
            <tr key={rowKey(row)} className="transition-colors hover:bg-primary-50 dark:hover:bg-primary-950/40">
              {columns.map((column) => (
                <td key={column.key} className="px-4 py-3 text-ink">
                  {column.render ? column.render(row) : row[column.key]}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
