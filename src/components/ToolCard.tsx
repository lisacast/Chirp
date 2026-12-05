import Link from "next/link";
import ToolGlyph from "./ToolGlyph";
import { MODULE_THEME, THEMES } from "@/data/art";
import { ENGINE_LABEL, type Tool } from "@/data/tools";

// Tool tile: pastel block in the tool's module colour, a white icon tile, kind and time chips.
export default function ToolCard({ tool, wide = false }: { tool: Tool; wide?: boolean }) {
  const th = THEMES[MODULE_THEME[tool.module]];
  return (
    <Link
      href={`/tools/${tool.id}`}
      className={`flex flex-col gap-3 rounded-[20px] p-4 hover:ring-2 hover:ring-inset ${wide ? "w-44 shrink-0 snap-start sm:w-52" : "h-full"}`}
      style={{ background: th.tint, ["--tw-ring-color" as string]: th.solid }}
    >
      <span className="flex items-start justify-between gap-2">
        <span className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-white" style={{ color: th.solid }}>
          <ToolGlyph kind={tool.engine.kind} className="h-7 w-7" />
        </span>
        <span className="chip bg-white text-ink">{tool.minutes} min</span>
      </span>
      <span className="mt-auto">
        <span className="block text-xs font-extrabold" style={{ color: th.solid }}>
          {ENGINE_LABEL[tool.engine.kind]}
        </span>
        <span className="block font-display text-lg font-extrabold leading-tight">{tool.name}</span>
      </span>
    </Link>
  );
}
