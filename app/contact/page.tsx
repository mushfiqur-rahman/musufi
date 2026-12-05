import { InfoPageView, infoMetadata } from "@/components/info-page";

export async function generateMetadata() {
  return infoMetadata("contact");
}

export default function Page() {
  return <InfoPageView slug="contact" />;
}
