"use client";

import Link from "next/link";
import Shell from "@/components/Shell";
import ToolPlayer from "@/components/ToolPlayer";
import ToolCard from "@/components/ToolCard";
import ToolGlyph from "@/components/ToolGlyph";
import { moduleTheme } from "@/data/art";
import { ENGINE_LABEL, getTool, TOOLS } from "@/data/tools";
import { getModule, getSkill } from "@/data/skills";

export default function ToolView({ id }: { id: string }) {
  const tool = getTool(id);
  if (!tool) return null;
  const th = moduleTheme(tool.module);
  const skill = getSkill(tool.skillId);
  const mod = getModule(tool.module);
  const same = TOOLS.filter((x) => x.module === tool.module && x.id !== tool.id);
  const start = TOOLS.indexOf(tool) % Math.max(1, same.length);
  const more = [...same.slice(start), ...same.slice(0, start)].slice(0, 6);
  return (
    <Shell width="medium">
      <nav className="text-sm font-bold">
        <Link href="/tools" className="text-purple hover:underline">
          Tools
        </Link>
        <span className="text-muted"> / </span>
        <span style={{ color: th.solid }}>{mod.name}</span>
      </nav>
      <div className="mt-2 flex items-center gap-3.5">
        <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-[18px]" style={{ background: th.tint, color: th.solid }}>
          <ToolGlyph kind={tool.engine.kind} className="h-8 w-8" />
        </span>
        <div className="min-w-0">
          <h1 className="text-[1.65rem] leading-[1.1] sm:text-[1.9rem]">{tool.name}</h1>
          <p className="mt-0.5 text-sm font-semibold text-soft">
            {ENGINE_LABEL[tool.engine.kind]} · {tool.minutes} min
          </p>
        </div>
      </div>
      <p className="mt-3 text-soft">{tool.blurb}</p>
      <div className="mt-4">
        <ToolPlayer key={tool.id} tool={tool} />
      </div>
      {skill && (
        <Link href={`/skills/${skill.id}`} className="mt-5 flex items-center gap-3 rounded-[20px] p-4 hover:ring-2 hover:ring-inset" style={{ background: th.tint, ["--tw-ring-color" as string]: th.solid }}>
          <span className="min-w-0 flex-1">
            <span className="block text-xs font-extrabold" style={{ color: th.solid }}>
              Skill behind this tool
            </span>
            <span className="block font-bold text-oxford">{skill.name}</span>
            <span className="block text-sm text-muted">{skill.tagline}</span>
          </span>
          <span aria-hidden className="text-xl text-oxford">›</span>
        </Link>
      )}
      <h2 className="mt-8 text-xl">More {mod.name} tools</h2>
      <div className="no-bar -mx-4 mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-2 md:mx-0 md:px-0">
        {more.map((x) => (
          <ToolCard key={x.id} tool={x} wide />
        ))}
      </div>
    </Shell>
  );
}
