import type { Art } from "@/lib/products";

// Product image slot. Until real photos exist it shows a flat illustration
// for the product type. Later: swap for <Image src=... alt=... /> from next/image.
export function ProductPhoto({ label, art, src, className, closeUp, note }: { label: string; art?: Art; src?: string; className?: string; closeUp?: boolean; note?: string }) {
  if (src) {
    return (
      <div className={`photo-slot photo${className ? ` ${className}` : ""}`}>
        {/* Already resized at upload; plain img avoids server-side image processing (no native deps). */}
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={src} alt={label} loading="lazy" decoding="async" />
      </div>
    );
  }
  if (!art) {
    return (
      <div className={`photo-slot${className ? ` ${className}` : ""}`} role="img" aria-label={label}>
        <span>{note ?? "ছবি আসছে"}</span>
      </div>
    );
  }
  return (
    <div className={`photo-slot art${closeUp ? " close" : ""}${className ? ` ${className}` : ""}`}>
      <svg viewBox="0 0 200 200" role="img" aria-label={label || undefined} aria-hidden={label ? undefined : true}>
        <ellipse cx="100" cy="176" rx="58" ry="7" fill="#173F2A" opacity=".10" />
        {art in shapes ? shapes[art] : null}
      </svg>
    </div>
  );
}

// Palette shared by all illustrations so they read as one set.
const C = {
  green: "#23613F",
  greenDark: "#173F2A",
  cream: "#FBF7EC",
  amber: "#D9962A",
  amberLight: "#EDB54C",
  honey: "#C9821C",
  ghee: "#F1D27C",
  red: "#A8461E",
  brown: "#8A5426",
  brownLight: "#B5793A",
  silver: "#C9D3D6",
  silverDark: "#8C9BA1",
  ink: "#24302A",
  hi: "#FFFFFF",
  // Bakery set
  choco: "#5B3120",
  chocoLight: "#7E4A2E",
  crust: "#C9792F",
  crustLight: "#E7A957",
  butter: "#F7DE95",
  icing: "#FFF6EA",
  berry: "#D9435F",
  pink: "#F6B3C4",
  pinkDeep: "#E98AA3",
  plate: "#F3E7D6",
  syrup: "#F5D9A6",
  pista: "#8DB25A",
  clay: "#B5603A",
  clayDark: "#8E4527",
  clayLight: "#CF7C52",
  doiTop: "#E9C28A",
};

const Label = ({ x, y, w, h }: { x: number; y: number; w: number; h: number }) => (
  <>
    <rect x={x} y={y} width={w} height={h} rx="4" fill={C.cream} />
    <path d={`M${x + w / 2 - 7} ${y + h / 2 + 5}c0-8 5-12 13-13-1 8-5 12-13 13Z`} fill={C.green} />
  </>
);

const shapes: Record<Art, React.ReactNode> = {
  doi: (
    <>
      {/* Clay pot (hari) of set yogurt with a caramel top */}
      <path d="M40 92h120c0 44-22 76-60 76S40 136 40 92Z" fill={C.clay} />
      <path d="M44 112c18 6 94 6 112 0" stroke={C.clayDark} strokeWidth="3" fill="none" strokeLinecap="round" opacity=".5" />
      <path d="M56 140c14 8 74 8 88 0" stroke={C.clayLight} strokeWidth="4" fill="none" strokeLinecap="round" opacity=".6" />
      <ellipse cx="100" cy="92" rx="64" ry="14" fill={C.clayDark} />
      <ellipse cx="100" cy="90" rx="56" ry="10" fill={C.doiTop} />
      <ellipse cx="92" cy="88" rx="22" ry="3.5" fill={C.hi} opacity=".45" />
      <path d="M56 104v34" stroke={C.hi} strokeOpacity=".2" strokeWidth="6" strokeLinecap="round" />
    </>
  ),
  bun: (
    <>
      <ellipse cx="100" cy="158" rx="70" ry="10" fill={C.plate} />
      <path d="M38 150c0-38 28-62 62-62s62 24 62 62Z" fill={C.crust} />
      <path d="M50 136c4-24 24-40 50-40s46 16 50 40" fill="none" stroke={C.crustLight} strokeWidth="9" strokeLinecap="round" opacity=".75" />
      <g fill={C.icing}>
        <ellipse cx="80" cy="108" rx="3" ry="1.6" transform="rotate(-20 80 108)" /><ellipse cx="96" cy="100" rx="3" ry="1.6" />
        <ellipse cx="114" cy="104" rx="3" ry="1.6" transform="rotate(25 114 104)" /><ellipse cx="128" cy="116" rx="3" ry="1.6" transform="rotate(40 128 116)" />
        <ellipse cx="70" cy="122" rx="3" ry="1.6" transform="rotate(-40 70 122)" /><ellipse cx="104" cy="118" rx="3" ry="1.6" transform="rotate(10 104 118)" />
        <ellipse cx="88" cy="124" rx="3" ry="1.6" transform="rotate(-10 88 124)" />
      </g>
    </>
  ),

  cake: (
    <>
      <ellipse cx="100" cy="164" rx="70" ry="10" fill={C.plate} />
      <path d="M44 92h112v64a6 6 0 0 1-6 6H50a6 6 0 0 1-6-6Z" fill={C.choco} />
      <rect x="44" y="118" width="112" height="8" fill={C.pink} />
      <path d="M44 92h112v12c-6 0-6 12-12 12s-6-10-12-10-6 16-12 16-6-12-12-12-6 8-12 8-6-14-12-14-6 10-12 10-6-8-12-8-6 6-12 6Z" fill={C.icing} />
      <ellipse cx="100" cy="92" rx="56" ry="10" fill={C.icing} />
      <g fill={C.pink}><circle cx="62" cy="88" r="6" /><circle cx="84" cy="84" r="6" /><circle cx="116" cy="84" r="6" /><circle cx="138" cy="88" r="6" /></g>
      <circle cx="100" cy="76" r="9" fill={C.berry} />
      <path d="M100 67c2-8 8-12 14-12" stroke={C.green} strokeWidth="2.5" fill="none" strokeLinecap="round" />
      <circle cx="97" cy="73" r="2.5" fill={C.hi} opacity=".6" />
      <path d="M52 132v20" stroke={C.hi} strokeOpacity=".18" strokeWidth="6" strokeLinecap="round" />
    </>
  ),
  cupcake: (
    <>
      <path d="M58 104h84l-12 66H70Z" fill={C.pinkDeep} />
      <g stroke={C.pink} strokeWidth="5"><path d="M72 106l6 62" /><path d="M90 106l2 62" /><path d="M110 106l-2 62" /><path d="M128 106l-6 62" /></g>
      <path d="M50 108c-8-14 4-26 18-24 0-16 16-24 30-18 6-12 24-10 28 2 14-4 28 6 24 20 12 2 18 12 12 20Z" fill={C.icing} />
      <path d="M66 92c10-6 22-4 30 2M104 76c10-4 20 0 24 6" stroke={C.pink} strokeWidth="4" fill="none" strokeLinecap="round" />
      <g fill={C.berry}><rect x="70" y="96" width="6" height="3" rx="1.5" transform="rotate(30 73 97)" /><rect x="118" y="94" width="6" height="3" rx="1.5" transform="rotate(-25 121 95)" /><rect x="96" y="88" width="6" height="3" rx="1.5" /></g>
      <g fill={C.pista}><rect x="84" y="82" width="6" height="3" rx="1.5" transform="rotate(-30 87 83)" /><rect x="128" y="102" width="6" height="3" rx="1.5" transform="rotate(40 131 103)" /></g>
      <circle cx="100" cy="56" r="10" fill={C.berry} />
      <path d="M100 46c2-8 8-12 14-12" stroke={C.green} strokeWidth="2.5" fill="none" strokeLinecap="round" />
      <circle cx="96" cy="52" r="3" fill={C.hi} opacity=".6" />
    </>
  ),
  cookie: (
    <>
      <circle cx="80" cy="120" r="46" fill={C.crust} />
      <circle cx="80" cy="120" r="40" fill={C.crustLight} />
      <g fill={C.choco}><circle cx="66" cy="104" r="6" /><circle cx="94" cy="110" r="5" /><circle cx="74" cy="134" r="6" /><circle cx="100" cy="134" r="4" /><circle cx="58" cy="124" r="4" /></g>
      <path d="M118 74a44 44 0 1 1-6 84c8-8 4-16-4-18 10-6 6-18-4-18 8-10 4-22-4-24 6-10 10-18 18-24Z" fill={C.crust} />
      <path d="M124 82a36 36 0 1 1-8 70c4-8 0-14-6-16 8-6 4-16-4-16 6-8 2-18-4-20 6-8 12-14 22-18Z" fill={C.crustLight} />
      <g fill={C.choco}><circle cx="140" cy="100" r="5" /><circle cx="152" cy="126" r="6" /><circle cx="132" cy="140" r="5" /><circle cx="128" cy="116" r="4" /></g>
    </>
  ),
  bread: (
    <>
      <path d="M36 112c0-34 28-52 64-52s64 18 64 52v44a8 8 0 0 1-8 8H44a8 8 0 0 1-8-8Z" fill={C.crust} />
      <path d="M46 112c0-28 24-44 54-44s54 16 54 44" fill="none" stroke={C.crustLight} strokeWidth="8" strokeLinecap="round" opacity=".7" />
      <g stroke={C.butter} strokeWidth="6" strokeLinecap="round"><path d="M64 88l14 16" /><path d="M92 80l14 16" /><path d="M120 84l14 16" /></g>
      <path d="M44 136h112" stroke={C.choco} strokeOpacity=".2" strokeWidth="3" />
    </>
  ),
  croissant: (
    <>
      <path d="M30 128c6-30 34-52 70-52s64 22 70 52c-10 8-22 6-30-2-8 10-22 12-32 4-6 8-10 10-8 10s-2-2-8-10c-10 8-24 6-32-4-8 8-20 10-30 2Z" fill={C.crust} />
      <path d="M62 86c-4 14-2 30 6 42M100 76v56M138 86c4 14 2 30-6 42" stroke={C.choco} strokeOpacity=".35" strokeWidth="4" fill="none" strokeLinecap="round" />
      <path d="M60 92c10-8 24-12 40-12s30 4 40 12" stroke={C.crustLight} strokeWidth="6" fill="none" strokeLinecap="round" />
      <path d="M30 128c-6 6-8 14-4 18 8 0 16-6 20-14M170 128c6 6 8 14 4 18-8 0-16-6-20-14" fill={C.crustLight} />
    </>
  ),
  mishti: (
    <>
      <path d="M34 104h132c0 36-30 62-66 62s-66-26-66-62Z" fill={C.berry} />
      <path d="M34 104h132c0 6-1 10-2 14H36c-1-4-2-8-2-14Z" fill={C.pinkDeep} />
      <ellipse cx="100" cy="104" rx="66" ry="12" fill={C.syrup} />
      <g fill={C.icing} stroke="#EADCC6" strokeWidth="1.5"><circle cx="72" cy="96" r="16" /><circle cx="128" cy="96" r="16" /><circle cx="100" cy="88" r="17" /></g>
      <g fill={C.hi}><circle cx="66" cy="90" r="4" /><circle cx="94" cy="81" r="4" /><circle cx="122" cy="90" r="4" /></g>
      <path d="M58 132c14 12 70 12 84 0" stroke={C.hi} strokeOpacity=".3" strokeWidth="4" fill="none" strokeLinecap="round" />
    </>
  ),
  kalojam: (
    <>
      <ellipse cx="100" cy="150" rx="72" ry="16" fill={C.plate} />
      <ellipse cx="100" cy="146" rx="60" ry="10" fill={C.syrup} />
      <g fill={C.choco}><rect x="44" y="108" width="52" height="34" rx="17" /><rect x="104" y="108" width="52" height="34" rx="17" /><rect x="72" y="84" width="56" height="36" rx="18" /></g>
      <g fill={C.chocoLight}><rect x="52" y="112" width="20" height="6" rx="3" /><rect x="112" y="112" width="20" height="6" rx="3" /><rect x="82" y="88" width="22" height="6" rx="3" /></g>
      <g fill={C.icing} opacity=".8"><circle cx="84" cy="102" r="1.6" /><circle cx="110" cy="98" r="1.6" /><circle cx="64" cy="128" r="1.6" /><circle cx="134" cy="126" r="1.6" /></g>
    </>
  ),
  sandesh: (
    <>
      <ellipse cx="100" cy="150" rx="74" ry="18" fill={C.plate} />
      <g fill={C.butter}><path d="M44 138c0-14 10-22 22-22s22 8 22 22Z" /><path d="M112 138c0-14 10-22 22-22s22 8 22 22Z" /><path d="M76 120c0-16 11-26 24-26s24 10 24 26Z" /></g>
      <g fill="none" stroke={C.crust} strokeOpacity=".5" strokeWidth="2"><path d="M52 130c8-6 20-6 28 0" /><path d="M120 130c8-6 20-6 28 0" /><path d="M86 110c8-6 20-6 28 0" /></g>
      <g fill={C.pista}><circle cx="66" cy="118" r="3.5" /><circle cx="134" cy="118" r="3.5" /><circle cx="100" cy="96" r="3.5" /></g>
      <path d="M40 140h120" stroke={C.crust} strokeOpacity=".15" strokeWidth="3" />
    </>
  ),
  bottle: (
    <>
      <rect x="86" y="26" width="28" height="14" rx="3" fill={C.green} />
      <path d="M88 40h24v14l14 18v92a8 8 0 0 1-8 8H82a8 8 0 0 1-8-8V72l14-18Z" fill={C.amber} />
      <path d="M82 80v76" stroke={C.hi} strokeOpacity=".35" strokeWidth="6" strokeLinecap="round" />
      <Label x={84} y={98} w={32} h={40} />
    </>
  ),
  jar: (
    <>
      <rect x="62" y="40" width="76" height="18" rx="5" fill={C.green} />
      <path d="M58 62h84a6 6 0 0 1 6 6v94a10 10 0 0 1-10 10H62a10 10 0 0 1-10-10V68a6 6 0 0 1 6-6Z" fill={C.honey} />
      <path d="M58 62h84a6 6 0 0 1 6 6v10H52V68a6 6 0 0 1 6-6Z" fill={C.amberLight} opacity=".7" />
      <path d="M64 86v70" stroke={C.hi} strokeOpacity=".3" strokeWidth="6" strokeLinecap="round" />
      <Label x={76} y={100} w={48} h={40} />
    </>
  ),
  ghee: (
    <>
      <rect x="60" y="54" width="80" height="16" rx="5" fill={C.green} />
      <path d="M56 72h88v88a12 12 0 0 1-12 12H68a12 12 0 0 1-12-12Z" fill={C.ghee} />
      <path d="M64 84v72" stroke={C.hi} strokeOpacity=".45" strokeWidth="6" strokeLinecap="round" />
      <Label x={78} y={104} w={44} h={36} />
    </>
  ),
  pickle: (
    <>
      <rect x="68" y="34" width="64" height="16" rx="5" fill={C.green} />
      <path d="M66 52h68l8 12v98a10 10 0 0 1-10 10H68a10 10 0 0 1-10-10V64Z" fill={C.red} />
      <g fill={C.amberLight}>
        <path d="M74 80c8-4 18-2 20 6s-8 10-16 8-8-12-4-14Z" />
        <path d="M108 92c8-6 20-2 20 6s-10 10-18 8-6-10-2-14Z" />
        <path d="M82 116c8-4 18 0 18 8s-10 8-16 6-6-12-2-14Z" />
      </g>
      <path d="M68 70v84" stroke={C.hi} strokeOpacity=".25" strokeWidth="5" strokeLinecap="round" />
      <rect x="74" y="138" width="52" height="22" rx="4" fill={C.cream} />
    </>
  ),
  gur: (
    <>
      <ellipse cx="100" cy="150" rx="62" ry="18" fill={C.brown} />
      <path d="M38 132c0-10 28-18 62-18s62 8 62 18v18c0 10-28 18-62 18s-62-8-62-18Z" fill={C.brown} />
      <ellipse cx="100" cy="132" rx="62" ry="18" fill={C.brownLight} />
      <ellipse cx="100" cy="104" rx="48" ry="14" fill={C.brown} />
      <path d="M52 92c0-8 22-14 48-14s48 6 48 14v12c0 8-22 14-48 14s-48-6-48-14Z" fill={C.brown} />
      <ellipse cx="100" cy="92" rx="48" ry="14" fill={C.brownLight} />
      <path d="M78 88c8-3 20-3 30 0" stroke={C.hi} strokeOpacity=".35" strokeWidth="3" strokeLinecap="round" fill="none" />
    </>
  ),
  muri: (
    <>
      <path d="M52 64h96l-8 104H60Z" fill="#E6D9B8" />
      <path d="M52 64h96v16H52Z" fill={C.green} />
      <g fill={C.cream} stroke="#D3C39C" strokeWidth="1.2">
        <ellipse cx="78" cy="56" rx="9" ry="5" />
        <ellipse cx="98" cy="50" rx="9" ry="5" transform="rotate(-20 98 50)" />
        <ellipse cx="118" cy="56" rx="9" ry="5" transform="rotate(15 118 56)" />
        <ellipse cx="88" cy="44" rx="8" ry="4.5" transform="rotate(25 88 44)" />
        <ellipse cx="110" cy="42" rx="8" ry="4.5" />
      </g>
      <rect x="74" y="104" width="52" height="36" rx="4" fill={C.cream} />
      <path d="M93 128c0-8 5-12 13-13-1 8-5 12-13 13Z" fill={C.green} />
    </>
  ),
  fish: (
    <>
      <path d="M30 104c20-30 68-40 110-24l18-20c4 16 4 32 0 48 0 0 0 0 0 0-2 14-2 28 0 40l-18-20c-42 16-90 6-110-24Z" fill={C.silver} />
      <path d="M30 104c20-30 68-40 110-24l2 4c-40-10-84-2-112 20Z" fill={C.hi} opacity=".55" />
      <path d="M30 104c20 30 68 40 110 24l2-2c-40 10-84 2-112-22Z" fill={C.silverDark} opacity=".6" />
      <path d="M62 86c6 10 6 26 0 36" stroke={C.silverDark} strokeWidth="3" fill="none" strokeLinecap="round" />
      <circle cx="46" cy="98" r="5" fill={C.ink} />
      <circle cx="47.5" cy="96.5" r="1.6" fill={C.hi} />
    </>
  ),
  prawn: (
    <>
      <path d="M150 70c-30-26-90-20-100 24-8 34 26 60 60 50l-6-14c-24 4-42-12-36-34 8-28 50-32 72-14Z" fill="#E58A5A" />
      <g stroke="#C4643A" strokeWidth="3" fill="none" strokeLinecap="round">
        <path d="M76 70c4 10 4 22 0 32" />
        <path d="M96 64c4 12 4 24 0 36" />
        <path d="M116 66c4 10 4 20 0 30" />
      </g>
      <path d="M104 130l-14 22 26-6Z" fill="#C4643A" />
      <circle cx="142" cy="72" r="4" fill={C.ink} />
      <path d="M150 68c14-14 26-22 36-26M148 74c16-6 28-6 38-4" stroke="#C4643A" strokeWidth="2.5" fill="none" strokeLinecap="round" />
    </>
  ),
  stem: (
    <>
      <g transform="rotate(-18 100 110)">
        <rect x="40" y="76" width="120" height="22" rx="11" fill={C.brownLight} />
        <rect x="40" y="76" width="120" height="7" rx="3.5" fill={C.hi} opacity=".25" />
        <rect x="88" y="74" width="8" height="26" rx="3" fill={C.brown} />
      </g>
      <g transform="rotate(8 100 130)">
        <rect x="34" y="118" width="132" height="24" rx="12" fill="#7C6A3A" />
        <rect x="34" y="118" width="132" height="7" rx="3.5" fill={C.hi} opacity=".2" />
        <rect x="70" y="116" width="8" height="28" rx="3" fill={C.brown} />
        <rect x="124" y="116" width="8" height="28" rx="3" fill={C.brown} />
      </g>
      <path d="M150 64c10-12 22-14 30-10-6 10-18 14-30 10Z" fill={C.green} />
    </>
  ),
};
