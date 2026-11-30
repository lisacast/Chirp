"use client";

import { loadProfile, updateProfile, type Profile } from "./profile";

// Optional features. Turning one off hides it from menus and Today. Nothing is deleted.
export interface Feature {
  id: string;
  name: string;
  desc: string;
  emoji: string;
  tint: string;
}

export const FEATURES: Feature[] = [
  { id: "meditate", name: "Meditate", desc: "Guided meditations you read at your own pace.", emoji: "🌙", tint: "#F1EAFF" },
  { id: "learn", name: "Learn", desc: "Short articles and guides to every skill.", emoji: "📚", tint: "#FFF8DC" },
  { id: "progress", name: "Progress and bingo", desc: "Streaks, badges and the skills bingo card.", emoji: "🏆", tint: "#E6F7EE" },
  { id: "roleplay", name: "Practice conversations", desc: "Role-play a hard talk with Chirp before the real one.", emoji: "🎭", tint: "#FFEAF1" },
  { id: "reflection", name: "Daily reflection", desc: "One thought to sit with on your Today page.", emoji: "💭", tint: "#E8F1FF" },
  { id: "joy", name: "Joy finder", desc: "Ideas for small things that lift your mood.", emoji: "☀️", tint: "#FFF8DC" },
  { id: "mindful", name: "Timed mindful exercises", desc: "Simple timers for mindful moments.", emoji: "⏱️", tint: "#E8F1FF" },
];

export const isOn = (p: Profile | null, id: string) => !(p?.off ?? []).includes(id);

export function setFeature(id: string, on: boolean): Profile {
  const off = new Set(loadProfile().off ?? []);
  if (on) off.delete(id);
  else off.add(id);
  return updateProfile({ off: [...off] });
}
