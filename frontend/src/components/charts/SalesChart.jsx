import {
  Area,
  AreaChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'

const moneyFormatter = new Intl.NumberFormat('en-US', {
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
})

function shortLabel(label) {
  if (!label) return ''
  // "2026-11-21" -> "21 Nov"; "2026-11" -> "Nov 26"; "2026-11-16" (week) -> "16 Nov"
  const parts = String(label).split('-')
  if (parts.length === 3) return `${parts[2]}/${parts[1]}`
  if (parts.length === 2) return `${parts[1]}/${parts[0].slice(2)}`
  return label
}

export default function SalesChart({ data = [], height = 280 }) {
  if (!data.length) return null

  return (
    <div style={{ height }} className="w-full" dir="ltr">
      <ResponsiveContainer width="100%" height="100%">
        <AreaChart data={data} margin={{ top: 8, right: 12, bottom: 0, left: -12 }}>
          <defs>
            <linearGradient id="sellioRevenueFill" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stopColor="#2563EB" stopOpacity={0.28} />
              <stop offset="100%" stopColor="#2563EB" stopOpacity={0.02} />
            </linearGradient>
          </defs>
          <CartesianGrid stroke="#E2E8F0" strokeDasharray="3 3" vertical={false} />
          <XAxis
            dataKey="label"
            tickFormatter={shortLabel}
            tick={{ fill: '#64748B', fontSize: 11 }}
            tickLine={false}
            axisLine={{ stroke: '#E2E8F0' }}
            minTickGap={16}
          />
          <YAxis
            tickFormatter={(value) => moneyFormatter.format(value)}
            tick={{ fill: '#64748B', fontSize: 11 }}
            tickLine={false}
            axisLine={false}
            width={52}
          />
          <Tooltip
            cursor={{ stroke: '#2563EB', strokeWidth: 1 }}
            contentStyle={{
              borderRadius: 12,
              border: '1px solid #E2E8F0',
              boxShadow: '0 8px 24px rgba(15, 23, 42, 0.08)',
              fontSize: 12,
            }}
            labelFormatter={(label) => String(label)}
            formatter={(value, name) => [
              moneyFormatter.format(value),
              name === 'revenue' ? 'Revenue' : 'Sales',
            ]}
          />
          <Area
            type="monotone"
            dataKey="revenue"
            stroke="#2563EB"
            strokeWidth={2.5}
            fill="url(#sellioRevenueFill)"
            dot={false}
            activeDot={{ r: 4, fill: '#2563EB' }}
          />
        </AreaChart>
      </ResponsiveContainer>
    </div>
  )
}
