import { X, Send, Sparkles, DollarSign, ArrowRight, LayoutGrid, RotateCcw, ThumbsUp, ThumbsDown, MessageCircle, Mail, Phone } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import { TRAINING_HUB_URL } from "../lib/api";
import { useWebsiteSettings } from "../lib/websiteSettings";
import { CATEGORIES } from "./chat/content";
import type { ChatAction, Message } from "./chat/types";
import { useChat } from "./chat/useChat";
import zmcLogo from "@assets/zmc_logo-removebg-preview_1771225841865.png";

interface ChatbotProps {
  onNavigate: (page: string) => void;
}

export default function Chatbot({ onNavigate }: ChatbotProps) {
  const { t } = useLanguage();
  const websiteSettings = useWebsiteSettings();
  const categoryLabels = {
    accreditation: t.chatbot.categories.accreditation,
    registration: t.chatbot.categories.registration,
    complaints: t.chatbot.categories.complaints,
    appeals: t.chatbot.categories.appeals,
    training: t.chatbot.categories.training,
  };
  const {
    isOpen,
    setIsOpen,
    messages,
    typing,
    input,
    setInput,
    showMenu,
    messagesEndRef,
    inputRef,
    toggleRef,
    clearChat,
    closeChat,
    selectCategory,
    handleAction,
    sendMessage,
    handleKeyDown,
    openLink,
    openPage,
    rate,
    resumable,
    resume,
    ask,
    suggestions,
    trackHandoff,
  } = useChat({ lang: t, settings: websiteSettings, categoryLabels, onNavigate });

  const renderActionIcon = (icon?: ChatAction["icon"]) => {
    if (icon === "fees") return <DollarSign className="w-3.5 h-3.5" />;
    if (icon === "menu") return <LayoutGrid className="w-3.5 h-3.5" />;
    if (icon === "link") return <ArrowRight className="w-3.5 h-3.5" />;
    return null;
  };

  const renderMessageContent = (message: Message, index: number) => {
    if (index === 0 && message.type === "bot") {
      let wordIdx = 0;
      return message.content.split(/(\s+)/).map((token, i) => {
        if (/^\s+$/.test(token) || token === "") return token;
        const delay = wordIdx * 0.045;
        wordIdx += 1;
        const clean = token.replace(/[^A-Za-z]/g, "");
        const isBrand = clean === "Zimbabwe" || clean === "Media" || clean === "Commission";
        return (
          <span
            key={i}
            className="welcome-word"
            style={{
              animationDelay: `${delay}s`,
              fontWeight: isBrand ? 700 : undefined,
              color: clean === "Media" ? "var(--primary)" : undefined,
            }}
          >
            {token}
          </span>
        );
      });
    }
    return message.content;
  };

  return (
    <>
      {!isOpen && (
        <a
          href={TRAINING_HUB_URL}
          target="_blank"
          rel="noopener noreferrer"
          className="fixed bottom-[72px] right-4 md:bottom-[108px] md:right-8 z-[1500] no-underline animate-bounce-gentle"
          style={{ animationDuration: "2s" }}
          data-testid="banner-media-hub"
          data-chat-ignore
        >
          <div
            className="flex items-center gap-2 py-3 px-6 md:py-4 md:px-8 rounded-xl text-white text-base md:text-lg font-bold shadow-lg"
            style={{
              background: "linear-gradient(135deg, #D4AF37 0%, #b8960f 100%)",
              boxShadow: "0 4px 16px rgba(212, 175, 55, 0.4)",
            }}
          >
            <Sparkles className="w-4 h-4 md:w-5 md:h-5" />
            {t.nav.mediaHub}
          </div>
        </a>
      )}

      {!isOpen && resumable && (
        <button
          onClick={resume}
          className="fixed bottom-4 right-[80px] md:bottom-8 md:right-[116px] z-[1500] flex items-center gap-2 py-2.5 px-4 rounded-full text-sm font-semibold cursor-pointer transition-all hover:scale-105 animate-chat-bubble"
          style={{ background: "#ffffff", color: "var(--primary-dark)", border: "2px solid var(--primary)", boxShadow: "0 4px 16px rgba(46, 125, 86, 0.25)" }}
          data-chat-ignore
          data-testid="button-back-to-chat"
        >
          <MessageCircle className="w-4 h-4" />
          Back to chat
        </button>
      )}

      <button
        ref={toggleRef}
        data-chat-ignore
        onClick={() => setIsOpen(!isOpen)}
        className="fixed bottom-4 right-4 md:bottom-8 md:right-8 w-14 h-14 md:w-[72px] md:h-[72px] rounded-full flex items-center justify-center cursor-pointer z-[1500] transition-all hover:scale-110"
        style={{
          background: "#ffffff",
          border: "3px solid var(--primary)",
          boxShadow: "0 4px 20px rgba(46, 125, 86, 0.3)",
        }}
        aria-label={isOpen ? "Close chat assistant" : "Open chat assistant"}
        data-testid="button-chatbot-toggle"
      >
        {isOpen ? (
          <X className="w-6 h-6 md:w-7 md:h-7" style={{ color: "var(--primary)" }} />
        ) : (
          <img src={zmcLogo} alt="ZMC Assistant" className="w-11 h-11 md:w-14 md:h-14 object-contain" />
        )}
      </button>

      <div
        data-chat-ignore
        onKeyDown={(e) => {
          if (e.key === "Escape" && isOpen) closeChat();
        }}
        className={`fixed bottom-20 md:bottom-28 right-2 md:right-8 w-[calc(100vw-16px)] md:w-[400px] max-w-[400px] h-[72vh] md:h-[560px] max-h-[calc(100vh-110px)] bg-white rounded-2xl md:rounded-[24px] z-[1500] flex flex-col overflow-hidden transition-all duration-300 ${
          isOpen
            ? "opacity-100 visible translate-y-0 scale-100"
            : "opacity-0 invisible translate-y-5 scale-95"
        }`}
        style={{ boxShadow: "0 24px 64px rgba(27, 94, 63, 0.22), 0 6px 18px rgba(0,0,0,0.08)", border: "1px solid var(--primary-lighter)", fontFamily: "var(--font-chat)", letterSpacing: "-0.01em" }}
      >
        {/* Header */}
        <div
          className="py-4 px-5 flex justify-between items-center relative overflow-hidden"
          style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
        >
          <div
            className="absolute -top-8 -right-6 w-28 h-28 rounded-full pointer-events-none"
            style={{ background: "radial-gradient(circle, rgba(255,255,255,0.22) 0%, transparent 70%)" }}
          />
          <div
            className="absolute -bottom-10 left-10 w-24 h-24 rounded-full pointer-events-none"
            style={{ background: "radial-gradient(circle, rgba(212,175,55,0.18) 0%, transparent 70%)" }}
          />
          <div className="flex items-center gap-3">
            <span
              className="w-11 h-11 rounded-full flex items-center justify-center bg-white overflow-hidden"
            >
              <img src={zmcLogo} alt={websiteSettings.chatbot_name} className="w-10 h-10 object-contain" />
            </span>
            <div>
              <h4 className="text-white text-base font-semibold m-0">
                {websiteSettings.chatbot_name}
              </h4>
              <span className="text-xs text-white/80 flex items-center gap-1.5">
                <span className="w-2 h-2 bg-green-400 rounded-full" />
                Online
              </span>
            </div>
          </div>
          <div className="flex items-center gap-2 relative z-10">
            <button
              onClick={clearChat}
              className="h-9 px-3 rounded-full flex items-center gap-1.5 cursor-pointer transition-all text-white border-none text-xs font-semibold hover:bg-white/30"
              style={{ background: "rgba(255,255,255,0.2)" }}
              aria-label="Clear chat"
              data-testid="button-chatbot-clear"
            >
              <RotateCcw className="w-4 h-4" />
              Clear
            </button>
            <button
              onClick={closeChat}
              className="w-9 h-9 rounded-full flex items-center justify-center cursor-pointer transition-all text-white border-none hover:bg-white/30"
              style={{ background: "rgba(255,255,255,0.2)" }}
              aria-label="Close chat"
              data-testid="button-chatbot-close"
            >
              <X className="w-5 h-5" />
            </button>
          </div>
        </div>

        {/* Messages */}
        <div role="log" aria-live="polite" aria-label="Chat messages" className="chat-scroll flex-1 overflow-y-auto p-4 flex flex-col gap-3" style={{ background: "linear-gradient(180deg, var(--neutral-50) 0%, #ffffff 100%)" }}>
          {messages.map((message, index) => (
            <div key={index} className={`animate-chat-bubble flex flex-col max-w-[88%] ${message.type === "bot" ? "self-start items-start" : "self-end items-end"}`}>
              <div className={`flex items-end gap-2 ${message.type === "bot" ? "" : "flex-row-reverse"}`}>
                {message.type === "bot" && (
                  <span
                    className="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 bg-white border mb-1 overflow-hidden"
                    style={{ borderColor: "var(--neutral-200)" }}
                  >
                    <img src={zmcLogo} alt="ZMC" className="w-6 h-6 object-contain" />
                  </span>
                )}
                <div
                  className={`py-3 px-4 text-[0.875rem] leading-relaxed ${index === 0 && message.type === "bot" ? "animate-welcome-glow" : ""}`}
                  style={{
                    borderRadius: message.type === "bot" ? "16px 16px 16px 4px" : "16px 16px 4px 16px",
                    background:
                      message.type === "bot"
                        ? "var(--white)"
                        : "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)",
                    color: message.type === "bot" ? "var(--neutral-700)" : "white",
                    boxShadow: message.type === "bot" ? "0 2px 10px rgba(0,0,0,0.06)" : "none",
                    border: message.type === "bot" ? "1px solid var(--neutral-100)" : "none",
                    whiteSpace: "pre-line",
                  }}
                >
                  {renderMessageContent(message, index)}
                </div>
              </div>

              {/* Record cards (press releases, tenders, vacancies, events) */}
              {message.type === "bot" && message.cards && message.cards.length > 0 && (
                <div className="flex flex-col gap-2 mt-2 ml-9 w-[calc(100%-2.25rem)]">
                  {message.cards.map((card) => (
                    <button
                      key={card.url}
                      onClick={() => openLink(card.url)}
                      className="text-left py-2.5 px-3 rounded-xl bg-white cursor-pointer transition-all hover:-translate-y-0.5"
                      style={{ border: "1px solid var(--neutral-200)", boxShadow: "0 2px 8px rgba(0,0,0,0.04)" }}
                      data-testid="chat-card"
                    >
                      {card.meta && (
                        <span className="block text-[0.7rem] font-semibold mb-0.5" style={{ color: "var(--primary)" }}>
                          {card.meta}
                        </span>
                      )}
                      <span className="block text-sm font-semibold" style={{ color: "var(--neutral-800)" }}>
                        {card.title}
                      </span>
                      {card.summary && (
                        <span
                          className="block text-xs mt-1"
                          style={{
                            color: "var(--neutral-600)",
                            whiteSpace: "pre-line",
                            ...(card.cta ? {} : { display: "-webkit-box", WebkitLineClamp: 2, WebkitBoxOrient: "vertical" as const, overflow: "hidden" }),
                          }}
                        >
                          {card.summary}
                        </span>
                      )}
                      {card.cta && (
                        <span className="flex items-center gap-1 text-xs font-semibold mt-2" style={{ color: "var(--primary-dark)" }}>
                          {card.cta}
                          <ArrowRight className="w-3.5 h-3.5" />
                        </span>
                      )}
                    </button>
                  ))}
                </div>
              )}

              {/* Human hand-off: email / WhatsApp / phone */}
              {message.type === "bot" && message.contactOptions && message.contactOptions.length > 0 && (
                <div className="flex flex-wrap gap-2 mt-2 ml-9">
                  {message.contactOptions.map((o) => (
                    <a
                      key={o.kind}
                      href={o.href}
                      target={o.kind === "whatsapp" ? "_blank" : undefined}
                      rel={o.kind === "whatsapp" ? "noopener noreferrer" : undefined}
                      className="flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-semibold cursor-pointer transition-all hover:-translate-y-0.5 text-white no-underline"
                      style={{ background: o.kind === "whatsapp" ? "#1f9d55" : "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                      onClick={() => message.handoff && trackHandoff(o.kind, message.handoff)}
                      data-testid={`handoff-${o.kind}`}
                    >
                      {o.kind === "email" ? <Mail className="w-3.5 h-3.5" /> : o.kind === "phone" ? <Phone className="w-3.5 h-3.5" /> : <MessageCircle className="w-3.5 h-3.5" />}
                      {o.label}
                    </a>
                  ))}
                </div>
              )}

              {/* Inline action buttons + link */}
              {(message.actions || message.link || message.links) && message.type === "bot" && (
                <div className="flex flex-wrap gap-2 mt-2 ml-9">
                  {message.actions?.map((action) => (
                    <button
                      key={action.value}
                      onClick={() => handleAction(action.value)}
                      className="flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-semibold cursor-pointer transition-all hover:-translate-y-0.5"
                      style={{
                        background: action.icon === "fees" ? "var(--accent-soft)" : "var(--primary-lighter)",
                        color: action.icon === "fees" ? "var(--accent-dark)" : "var(--primary-dark)",
                        border: `1px solid ${action.icon === "fees" ? "var(--accent)" : "var(--primary-light)"}`,
                      }}
                      data-testid={`action-${action.value}`}
                    >
                      {renderActionIcon(action.icon)}
                      {action.label}
                    </button>
                  ))}
                  {message.links?.map((l) => (
                    <button
                      key={l.url}
                      onClick={() => openLink(l.url)}
                      className={`flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-semibold cursor-pointer transition-all hover:-translate-y-0.5 text-left ${l.primary ? "text-white border-none" : ""}`}
                      style={
                        l.primary
                          ? { background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }
                          : { background: "var(--primary-lighter)", color: "var(--primary-dark)", border: "1px solid var(--primary-light)" }
                      }
                      data-testid="link-search-result"
                    >
                      {l.label}
                      <ArrowRight className="w-3.5 h-3.5 flex-shrink-0" />
                    </button>
                  ))}
                  {message.link && (
                    <button
                      onClick={() => openPage(message.link!.page)}
                      className="flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-semibold cursor-pointer transition-all hover:-translate-y-0.5 text-white border-none"
                      style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                      data-testid={`link-${message.link.page}`}
                    >
                      {message.link.label}
                      <ArrowRight className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>
              )}
              {message.type === "bot" && message.feedback && (
                <div className="flex items-center gap-1.5 mt-1.5 ml-9 text-xs" style={{ color: "var(--neutral-500)" }}>
                  {message.feedback.given ? (
                    <span data-testid={`feedback-thanks-${index}`}>Thanks for the feedback</span>
                  ) : (
                    <>
                      <span>Was this helpful?</span>
                      <button
                        onClick={() => rate(index, "up")}
                        className="w-7 h-7 rounded-full flex items-center justify-center cursor-pointer transition-all hover:scale-110"
                        style={{ background: "var(--primary-lighter)", color: "var(--primary-dark)", border: "1px solid var(--primary-light)" }}
                        aria-label="Helpful"
                        data-testid={`feedback-up-${index}`}
                      >
                        <ThumbsUp className="w-3.5 h-3.5" />
                      </button>
                      <button
                        onClick={() => rate(index, "down")}
                        className="w-7 h-7 rounded-full flex items-center justify-center cursor-pointer transition-all hover:scale-110"
                        style={{ background: "var(--white)", color: "var(--neutral-600)", border: "1px solid var(--neutral-200)" }}
                        aria-label="Not helpful"
                        data-testid={`feedback-down-${index}`}
                      >
                        <ThumbsDown className="w-3.5 h-3.5" />
                      </button>
                    </>
                  )}
                </div>
              )}
            </div>
          ))}

          {typing && (
            <div className="self-start flex items-end gap-2" data-testid="chat-typing" aria-label="Assistant is typing">
              <span
                className="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 bg-white border mb-1 overflow-hidden"
                style={{ borderColor: "var(--neutral-200)" }}
              >
                <img src={zmcLogo} alt="" className="w-6 h-6 object-contain" />
              </span>
              <div
                className="py-3 px-4 flex gap-1"
                style={{ borderRadius: "16px 16px 16px 4px", background: "var(--white)", border: "1px solid var(--neutral-100)", boxShadow: "0 2px 10px rgba(0,0,0,0.06)" }}
              >
                {[0, 1, 2].map((i) => (
                  <span
                    key={i}
                    className="w-2 h-2 rounded-full animate-pulse"
                    style={{ background: "var(--neutral-400)", animationDelay: `${i * 0.2}s` }}
                  />
                ))}
              </div>
            </div>
          )}

          {/* Category menu */}
          {showMenu && messages.length <= 1 && suggestions.length > 0 && (
            <div className="self-start w-full mt-1" data-testid="chat-suggestions">
              <p className="text-xs font-semibold mb-2 ml-1" style={{ color: "var(--neutral-500)" }}>
                TRY ASKING
              </p>
              <div className="flex flex-wrap gap-2">
                {suggestions.map((q) => (
                  <button
                    key={q}
                    onClick={() => ask(q)}
                    className="py-1.5 px-3 rounded-full text-xs font-semibold cursor-pointer transition-all hover:-translate-y-0.5 text-left"
                    style={{ background: "var(--primary-lighter)", color: "var(--primary-dark)", border: "1px solid var(--primary-light)" }}
                    data-testid="suggestion-chip"
                  >
                    {q}
                  </button>
                ))}
              </div>
            </div>
          )}

          {showMenu && (
            <div className="self-start w-full mt-1">
              <p className="text-xs font-semibold mb-2 ml-1" style={{ color: "var(--neutral-500)" }}>
                SELECT A CATEGORY
              </p>
              <div className="grid grid-cols-1 gap-2">
                {CATEGORIES.map((cat) => {
                  const Icon = cat.icon;
                  return (
                    <button
                      key={cat.key}
                      onClick={() => selectCategory(cat)}
                      className="flex items-center gap-3 py-3 px-4 rounded-xl bg-white cursor-pointer transition-all hover:-translate-y-0.5 text-left"
                      style={{ border: "1px solid var(--neutral-200)", boxShadow: "0 2px 8px rgba(0,0,0,0.04)" }}
                      data-testid={`category-${cat.key}`}
                    >
                      <span
                        className="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 text-white"
                        style={{ background: cat.color }}
                      >
                        <Icon className="w-5 h-5" />
                      </span>
                      <span className="text-sm font-semibold" style={{ color: "var(--neutral-800)" }}>
                        {categoryLabels[cat.key]}
                      </span>
                      <ArrowRight className="w-4 h-4 ml-auto" style={{ color: "var(--neutral-400)" }} />
                    </button>
                  );
                })}
              </div>
            </div>
          )}

          <div ref={messagesEndRef} />
        </div>

        {/* Input */}
        <div className="p-3 flex items-center gap-2" style={{ background: "var(--white)", borderTop: "1px solid var(--neutral-200)" }}>
          {!showMenu && (
            <button
              onClick={() => handleAction("menu")}
              className="w-10 h-10 rounded-full flex items-center justify-center cursor-pointer transition-all hover:scale-105 flex-shrink-0"
              style={{ background: "var(--primary-lighter)", color: "var(--primary-dark)", border: "1px solid var(--primary-light)" }}
              aria-label="Open main menu"
              data-testid="button-open-menu"
              title="Main menu"
            >
              <LayoutGrid className="w-5 h-5" />
            </button>
          )}
          <input
            ref={inputRef}
            type="text"
            value={input}
            maxLength={200}
            aria-label="Type your message"
            onChange={(e) => setInput(e.target.value)}
            onKeyDown={handleKeyDown}
            placeholder="Type your message..."
            className="flex-1 py-3 px-4 rounded-[25px] text-[0.9rem] transition-all focus:outline-none"
            style={{ border: "2px solid var(--neutral-200)", fontFamily: "var(--font-chat)" }}
            data-testid="input-chat-message"
          />
          <button
            onClick={sendMessage}
            disabled={!input.trim()}
            className="w-11 h-11 rounded-full flex items-center justify-center cursor-pointer transition-all hover:scale-105 border-none text-white flex-shrink-0 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
            style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
            aria-label="Send message"
            data-testid="button-send-message"
          >
            <Send className="w-5 h-5" />
          </button>
        </div>
      </div>
    </>
  );
}
