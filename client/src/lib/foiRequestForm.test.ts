import { describe, it, expect } from "vitest";
import { buildRequestMessage, formForTarget, validateRequest, slugify, ZMC_ENTITY_NAME, type FormState } from "./foiRequestForm";

const filled = (target: "zmc" | "other", patch: Partial<FormState> = {}): FormState => ({
  ...formForTarget(target),
  entityName: target === "zmc" ? ZMC_ENTITY_NAME : "Ministry of Health and Child Care",
  surname: "Moyo",
  forenames: "Tendai",
  idNumber: "63-123456A78",
  postalAddress: "P.O. Box 1, Harare",
  email: "tendai@example.com",
  details: "Minutes of the 2025 board meetings.",
  accessMethod: "View the images",
  signedAt: "Harare",
  signed: target === "zmc",
  ...patch,
});

describe("formForTarget", () => {
  it("locks ZMC as the entity for ZMC requests and leaves it blank for others", () => {
    expect(formForTarget("zmc")).toMatchObject({ entityTarget: "zmc", entityName: ZMC_ENTITY_NAME });
    expect(formForTarget("other")).toMatchObject({ entityTarget: "other", entityName: "" });
  });
});

describe("validateRequest", () => {
  it("accepts a complete form for either target", () => {
    expect(validateRequest(filled("zmc"))).toBeNull();
    expect(validateRequest(filled("other"))).toBeNull();
  });

  it("requires the particulars", () => {
    expect(validateRequest(filled("zmc", { idNumber: " " }))).toBe("Please complete all required fields.");
  });

  it("requires the entity name only for other entities", () => {
    expect(validateRequest(filled("other", { entityName: "" }))).toBe("Please complete all required fields.");
  });

  it("points ZMC requests made through the other-entity form to the ZMC option", () => {
    expect(validateRequest(filled("other", { entityName: "zimbabwe media commission" }))).toMatch(/Request Information from ZMC/);
  });

  it("requires the on-behalf particulars when ticked", () => {
    expect(validateRequest(filled("zmc", { onBehalf: true }))).toBe("Please complete all required fields.");
    expect(validateRequest(filled("zmc", { onBehalf: true, capacity: "Parent", otherSurname: "Moyo", otherForenames: "Rudo", otherIdNumber: "1" }))).toBeNull();
  });

  it("requires one access method", () => {
    expect(validateRequest(filled("other", { accessMethod: "" }))).toBe("Please choose one method of access.");
  });

  it("requires the electronic signature only for ZMC requests", () => {
    expect(validateRequest(filled("zmc", { signed: false }))).toBe("Please tick the box to sign the request.");
    expect(validateRequest(filled("other", { signed: false }))).toBeNull();
  });

  it("rejects ZMC requests too long for the endpoint", () => {
    expect(validateRequest(filled("zmc", { details: "x".repeat(10001) }))).toMatch(/too long/);
  });
});

describe("buildRequestMessage", () => {
  it("names the entity and records the electronic signing", () => {
    const msg = buildRequestMessage(filled("zmc"), new Date(2026, 11, 3), "id.pdf");
    expect(msg).toContain(`To: The Information Officer, ${ZMC_ENTITY_NAME}`);
    expect(msg).toContain("I.D. No.: 63-123456A78");
    expect(msg).toContain("Method of access preferred:\nView the images");
    expect(msg).toContain("Signed electronically at Harare this 3rd day of December 2026 by Tendai Moyo.");
    expect(msg).toContain("Attachment: id.pdf");
  });

  it("includes the on-behalf particulars", () => {
    const msg = buildRequestMessage(
      filled("zmc", { onBehalf: true, capacity: "Legal practitioner", otherSurname: "Ncube", otherForenames: "Sipho", otherIdNumber: "2" }),
      new Date(2026, 11, 21),
    );
    expect(msg).toContain("Capacity in which request is made on behalf of another person: Legal practitioner");
    expect(msg).toContain("Ncube, Sipho (I.D. No. 2)");
    expect(msg).toContain("this 21st day of December 2026 by Tendai Moyo on behalf of Sipho Ncube.");
  });
});

describe("slugify", () => {
  it("makes a safe filename part", () => {
    expect(slugify("Ministry of Health & Child Care")).toBe("ministry-of-health-child-care");
    expect(slugify("  ")).toBe("entity");
  });
});
