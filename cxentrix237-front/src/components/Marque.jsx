import logo from '../assets/logo.jpeg'

/** Logo circulaire CXENTRIX237 et signature « by RED TRAVEL ACADEMY », sur fond marine. */
export default function Marque({ grande = false }) {
  return (
    <div className="flex items-center gap-3">
      <img
        src={logo}
        alt="Logo CXENTRIX237"
        className={`rounded-full bg-white object-cover ${grande ? 'size-16' : 'size-12'}`}
      />
      <div className="flex flex-col gap-0.5">
        <span className={`font-titre font-extrabold tracking-wide text-white ${grande ? 'text-[26px]' : 'text-[19px]'}`}>
          CXENTRIX<span className="text-accent-clair">237</span>
        </span>
        <span className={`tracking-wider text-marine-clair ${grande ? 'text-xs' : 'text-[11px]'}`}>by RED TRAVEL ACADEMY</span>
      </div>
    </div>
  )
}
