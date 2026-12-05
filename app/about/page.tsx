import { InfoPageView, infoMetadata } from "@/components/info-page";

export async function generateMetadata() {
  return infoMetadata("about");
}

export default function Page() {
  return <InfoPageView slug="about" />;
}
