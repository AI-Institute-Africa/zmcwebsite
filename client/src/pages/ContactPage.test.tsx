import { describe, it, expect, vi, beforeEach } from "vitest";
import { fireEvent, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import ContactPage from "./ContactPage";
import { SubscribeProvider } from "../components/SubscribeDialog";
import { portalApi } from "../lib/api";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  CONTACT_EMAIL: "info@zmc.org.zw",
  portalApi: {
    getOffices: vi.fn(),
    submitContact: vi.fn().mockResolvedValue({ status: "success" }),
  },
}));

const getOfficesMock = portalApi.getOffices as unknown as ReturnType<typeof vi.fn>;
const submitContactMock = portalApi.submitContact as unknown as ReturnType<typeof vi.fn>;

function setup() {
  return renderWithProviders(
    <SubscribeProvider>
      <ContactPage onNavigate={vi.fn()} />
    </SubscribeProvider>,
  );
}

beforeEach(() => {
  getOfficesMock.mockReset().mockResolvedValue({
    data: [
      {
        id: 2,
        code: "BUL",
        name: "Regional Office – Bulawayo",
        region: "Bulawayo",
        address: "Zimbabwe Media Commission, 17 Rylanders Court, Windsor Park Complex, 16th Avenue, Famona, Bulawayo",
        phone: "+263 713 879 044",
        email: "info@zmc.org.zw",
        schedule: "Mon - Fri: 8:00 AM - 4:30 PM",
      },
    ],
  });
  submitContactMock.mockReset().mockResolvedValue({ status: "success" });
});

describe("ContactPage", () => {
  it("renders the hero and head office details", () => {
    setup();
    expect(screen.getByRole("heading", { level: 1, name: "Contact Us" })).toBeInTheDocument();
    expect(screen.getByTestId("text-office-name")).toHaveTextContent("Head Office - Harare");
    expect(screen.getByTestId("text-office-address")).toHaveTextContent("108 Swan Drive");
    expect(screen.getByTestId("text-postal-address")).toHaveTextContent("P.O Box BE 33, Harare");
    expect(screen.getByTestId("text-switchboard-0")).toHaveTextContent("+263 242 253509/10");
    expect(screen.getByTestId("text-directline-0")).toHaveTextContent("+263 242 253463");
    expect(screen.getByTestId("text-hotline")).toHaveTextContent("0719 299 150");
    expect(screen.getByTestId("text-hotline").querySelector("a")).toHaveAttribute("href", "tel:0719299150");
    expect(screen.getByTestId("text-whatsapp")).toHaveTextContent("0719 299 150");
    expect(screen.getByTestId("text-whatsapp").querySelector("a")).toHaveAttribute("href", "https://wa.me/263719299150");
    expect(screen.getByTestId("text-email")).toHaveAttribute("href", "mailto:info@zmc.org.zw");
    expect(screen.getByTestId("text-hours")).toHaveTextContent("Mon - Fri");
  });

  it("renders the Bulawayo regional office from the API and the map embed", async () => {
    setup();
    await screen.findByTestId("card-office-bulawayo");
    expect(screen.getByTestId("card-office-bulawayo")).toHaveTextContent("+263 713 879 044");
    expect(screen.getByTestId("iframe-google-map")).toHaveAttribute("title", "Head Office - Harare Location");
  });

  it("keeps the head office out of regional cards and fills missing Bulawayo details", async () => {
    getOfficesMock.mockResolvedValue({
      data: [
        { id: 1, code: "HQ", name: "Head Office (Harare)", region: "Harare", address: "Harare address" },
        { id: 2, code: "BYO", name: "Bulawayo Regional Office", region: "Bulawayo", address: "", phone: "" },
      ],
    });

    setup();

    expect(await screen.findByText("Bulawayo Regional Office")).toBeInTheDocument();
    await waitFor(() => expect(screen.queryByTestId("card-office-harare")).not.toBeInTheDocument());
    expect(screen.getByTestId("card-office-bulawayo")).toHaveTextContent(
      "17 Rylanders Court, Windsor Park Complex, 16th Avenue, Famona, Bulawayo",
    );
    expect(screen.getByTestId("card-office-bulawayo")).toHaveTextContent("+263 713 879 044");
    expect(screen.getByTestId("card-office-bulawayo").querySelector('a[href="tel:+263713879044"]')).toBeInTheDocument();
  });

  it("keeps the Bulawayo fallback when the offices API is unavailable", async () => {
    getOfficesMock.mockRejectedValueOnce(new Error("Network unavailable"));

    setup();

    expect(await screen.findByTestId("card-office-bulawayo")).toHaveTextContent("17 Rylanders Court");
    expect(screen.queryByTestId("card-office-harare")).not.toBeInTheDocument();
  });

  it("submits the contact form to the API", async () => {
    const user = userEvent.setup();
    setup();

    await user.type(screen.getByTestId("input-contact-firstname"), "Jane");
    await user.type(screen.getByTestId("input-contact-lastname"), "Doe");
    await user.type(screen.getByTestId("input-contact-email"), "jane@example.com");
    await user.selectOptions(screen.getByTestId("select-subject"), "general");
    await user.type(screen.getByTestId("textarea-message"), "Hello ZMC");

    fireEvent.submit(screen.getByTestId("button-send-message").closest("form") as HTMLFormElement);

    expect(await screen.findByText("Message Sent!")).toBeInTheDocument();
    expect(submitContactMock).toHaveBeenCalledWith({
      full_name: "Jane Doe",
      email: "jane@example.com",
      phone: "",
      subject: "general",
      message: "Hello ZMC",
    });
  });

  it("shows an error when required fields are missing", async () => {
    const user = userEvent.setup();
    setup();

    fireEvent.submit(screen.getByTestId("button-send-message").closest("form") as HTMLFormElement);

    expect(screen.getByText("Please fill in your name, email and message.")).toBeInTheDocument();
    expect(submitContactMock).not.toHaveBeenCalled();
  });

  it("opens the subscribe dialog from the contact form", async () => {
    const user = userEvent.setup();
    setup();
    await user.click(screen.getByTestId("button-subscribe-contact"));
    expect(await screen.findByTestId("dialog-subscribe")).toBeInTheDocument();
  });
});
