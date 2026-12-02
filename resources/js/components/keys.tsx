/**
 * Keyboard keys drawn as small caps, such as "G" "T" for a shortcut.
 */
export function Keys({ keys }: { keys: string[] }) {
    return (
        <span className="flex items-center gap-1">
            {keys.map((key) => (
                <kbd
                    key={key}
                    className="flex h-5 min-w-5 items-center justify-center rounded-sm border bg-muted px-1 font-mono text-[10px] text-muted-foreground uppercase"
                >
                    {key}
                </kbd>
            ))}
        </span>
    );
}
