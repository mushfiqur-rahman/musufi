import { InfoPageView, infoMetadata } from "@/components/info-page";

export async function generateMetadata() {
  return infoMetadata("terms");
}

export default function Page() {
  return <InfoPageView slug="terms" />;
}
