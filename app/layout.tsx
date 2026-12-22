import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Serenadia — Anime, in focus",
  description: "Concise news and announcements from the anime industry."
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="en"><body>{children}</body></html>;
}