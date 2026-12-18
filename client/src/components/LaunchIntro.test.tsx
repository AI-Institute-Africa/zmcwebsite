import { act, cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import LaunchIntro from "./LaunchIntro";

describe("LaunchIntro", () => {
  afterEach(() => {
    cleanup();
    vi.useRealTimers();
    sessionStorage.clear();
  });

  it("counts 3-2-1, welcomes the visitor and then reveals the website", () => {
    vi.useFakeTimers();
    render(<LaunchIntro />);

    expect(screen.getByTestId("launch-intro")).toBeInTheDocument();
    expect(screen.getByText("3")).toBeInTheDocument();

    act(() => vi.advanceTimersByTime(1000));
    expect(screen.getByText("2")).toBeInTheDocument();

    act(() => vi.advanceTimersByTime(1000));
    expect(screen.getByText("1")).toBeInTheDocument();

    act(() => vi.advanceTimersByTime(1000));
    expect(screen.getByText(/welcome to/i)).toBeInTheDocument();

    act(() => vi.advanceTimersByTime(2000));
    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });

  it("shows only once per session", () => {
    render(<LaunchIntro />);
    act(() => screen.getByRole("button", { name: "Skip" }).click());
    cleanup();

    render(<LaunchIntro />);
    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });

  it("lets visitors skip the intro", () => {
    render(<LaunchIntro />);

    act(() => screen.getByRole("button", { name: "Skip" }).click());

    expect(screen.queryByTestId("launch-intro")).not.toBeInTheDocument();
  });
});
