import { BadgeCheck, Building2, AlertTriangle, Scale, GraduationCap } from "lucide-react";
import type { WebsiteSettings } from "../../lib/websiteSettings";
import type { CategoryKey, Message } from "./types";

export interface Category {
  key: CategoryKey;
  icon: typeof BadgeCheck;
  color: string;
  page: string;
}

export const CATEGORIES: Category[] = [
  { key: "accreditation", icon: BadgeCheck, color: "#2E7D56", page: "accreditation" },
  { key: "registration", icon: Building2, color: "#1B5E3F", page: "registration" },
  { key: "complaints", icon: AlertTriangle, color: "#C62828", page: "complaints" },
  { key: "appeals", icon: Scale, color: "#0277BD", page: "appeals" },
  { key: "training", icon: GraduationCap, color: "#D4AF37", page: "media-hub" },
];

/**
 * Answer for one of the five main categories. The wording is edited by PR staff
 * in the portal (Website Text -> Chatbot answers); the buttons and links are fixed here.
 */
export function categoryContent(key: CategoryKey, settings: WebsiteSettings): Message {
  switch (key) {
    case "accreditation":
      return {
        type: "bot",
        content: settings.chatbot_answer_accreditation,
        actions: [
          { label: "View Fees", value: "fees:accreditation", icon: "fees" },
          { label: "Main Menu", value: "menu", icon: "menu" },
        ],
        link: { label: "More on Accreditation", page: "accreditation" },
      };
    case "registration":
      return {
        type: "bot",
        content: settings.chatbot_answer_registration,
        actions: [
          { label: "View Fees", value: "fees:registration", icon: "fees" },
          { label: "Main Menu", value: "menu", icon: "menu" },
        ],
        link: { label: "More on Registration", page: "registration" },
      };
    case "complaints":
      return {
        type: "bot",
        content: settings.chatbot_answer_complaints,
        actions: [{ label: "Main Menu", value: "menu", icon: "menu" }],
        link: { label: "How to Lodge a Complaint", page: "complaints" },
      };
    case "appeals":
      return {
        type: "bot",
        content: settings.chatbot_answer_appeals,
        actions: [{ label: "Main Menu", value: "menu", icon: "menu" }],
        link: { label: "How to Submit an Appeal", page: "appeals" },
      };
    case "training":
      return {
        type: "bot",
        content: settings.chatbot_answer_training,
        actions: [{ label: "Main Menu", value: "menu", icon: "menu" }],
        link: { label: "Visit the Media Hub", page: "media-hub" },
      };
  }
}
