export default function ArtifactSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="flex animate-pulse flex-col gap-2 rounded-2xl border-2 border-ink/20 bg-white p-3 motion-reduce:animate-none"
    >
      <div className="aspect-[4/3] w-full md:mx-auto md:w-[min(100%,calc((100dvh-35.25rem)*4/3))] md:min-w-40 rounded-xl bg-ink/10" />
      <div className="my-4.5 mx-auto h-9 w-1/2 rounded-xl bg-ink/10" />
      <div className="h-53.75 rounded-xl bg-ink/10" />
    </div>
  )
}