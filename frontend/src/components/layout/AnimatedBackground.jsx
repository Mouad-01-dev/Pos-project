/**
 * Login-only animated background. Colors are restricted to the brand blue and
 * dark slate shades. Blurred blobs float slowly behind the content.
 */
export default function AnimatedBackground() {
  return (
    <div className="absolute inset-0 overflow-hidden" aria-hidden="true">
      <div
        className="gradient-shift absolute inset-0"
        style={{
          backgroundImage:
            'linear-gradient(125deg, #0F172A 0%, #1E293B 28%, #2563EB 55%, #1E3A8A 78%, #0F172A 100%)',
        }}
      />
      <div className="floating-blob absolute -top-24 -start-24 h-80 w-80 rounded-full bg-primary-400/30 blur-3xl" />
      <div
        className="floating-blob absolute bottom-[-6rem] end-[-4rem] h-96 w-96 rounded-full bg-primary-300/25 blur-3xl"
        style={{ animationDelay: '-6s' }}
      />
      <div
        className="floating-blob absolute top-1/3 end-1/4 h-56 w-56 rounded-full bg-primary-600/30 blur-3xl"
        style={{ animationDelay: '-11s' }}
      />
      <div className="absolute inset-0 bg-dark/10" />
    </div>
  )
}
