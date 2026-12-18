import { act, cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import LaunchIntro from "./LaunchIntro";

describe("LaunchIntro", () => {
  afterEach(() => {
    cleanup();
    vi.useRealTimers();
    sessionStorage.clear();
  });

  it("counts down over the launch video and then reveals the website", () => {
    vi.useFakeTimers();
    render(<LaunchIntro />);

    expect(screen.getByTestId("launch-intro")).toBeInTheDocument();
    expect(screen.getByText("4")).toBeInTheDocument();
    expect(document.querySelector("video")?.getAttribute("src")).toBe("/01_ZMC_Official_Launch_Opening.mp4");

    act(() => vi.advanceTimersByTime(3000));
    expect(screen.getByText("1")).toBeInTheDocument();

    act(() => vi.advanceTimersByTime(1000));
    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });

  it("shows only once per session", () => {
    render(<LaunchIntro />);
    act(() => screen.getByRole("button", { name: "Skip intro" }).click());
    cleanup();

    render(<LaunchIntro />);
    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });

  it("lets visitors skip the intro", () => {
    render(<LaunchIntro />);

    act(() => screen.getByRole("button", { name: "Skip intro" }).click());

    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });
});
