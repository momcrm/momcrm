import * as SheetPrimitive from "@radix-ui/react-dialog"
import { XIcon } from "lucide-react"
import * as React from "react"

import { trackPointer } from "@/lib/pointer"
import { cn } from "@/lib/utils"

function Sheet({ ...props }: React.ComponentProps<typeof SheetPrimitive.Root>) {
  return <SheetPrimitive.Root data-slot="sheet" {...props} />
}

function SheetTrigger({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Trigger>) {
  return <SheetPrimitive.Trigger data-slot="sheet-trigger" {...props} />
}

function SheetClose({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Close>) {
  return <SheetPrimitive.Close data-slot="sheet-close" {...props} />
}

function SheetPortal({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Portal>) {
  return <SheetPrimitive.Portal data-slot="sheet-portal" {...props} />
}

function SheetOverlay({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Overlay>) {
  return (
    <SheetPrimitive.Overlay
      data-slot="sheet-overlay"
      className={cn(
        "data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 fixed inset-0 z-50 bg-[rgb(24_22_19/0.28)] dark:bg-black/55",
        className
      )}
      {...props}
    />
  )
}

const MIN_SHEET_WIDTH = 360
/** How much of the page a widened sheet leaves showing. */
const SHEET_GUTTER = 48
const KEYBOARD_STEP = 32

function readStoredWidth(key: string | undefined): number | null {
  if (!key) {
    return null
  }

  try {
    const width = Number(window.localStorage.getItem(key))

    return Number.isFinite(width) && width > 0 ? width : null
  } catch {
    return null
  }
}

function storeWidth(key: string | undefined, width: number | null): void {
  if (!key) {
    return
  }

  try {
    if (width === null) {
      window.localStorage.removeItem(key)
    } else {
      window.localStorage.setItem(key, String(Math.round(width)))
    }
  } catch {
    // The width just isn't remembered.
  }
}

/**
 * A panel that slides in from one side. A left or right sheet can be made
 * `resizable`: dragging its inner edge (or using the arrow keys on it) sets
 * its width, double-clicking the edge resets it, and `widthStorageKey`
 * remembers the width in this browser.
 */
function SheetContent({
  className,
  children,
  side = "right",
  resizable = false,
  widthStorageKey,
  style,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Content> & {
  side?: "top" | "right" | "bottom" | "left"
  resizable?: boolean
  widthStorageKey?: string
}) {
  const contentRef = React.useRef<HTMLDivElement>(null)
  const canResize = resizable && (side === "left" || side === "right")
  const [width, setWidth] = React.useState<number | null>(() =>
    canResize && typeof window !== "undefined"
      ? readStoredWidth(widthStorageKey)
      : null
  )
  const widthRef = React.useRef(width)
  /** Dragging away from the page widens the sheet. */
  const direction = side === "right" ? -1 : 1

  const resizeTo = (next: number | null) => {
    const clamped =
      next === null
        ? null
        : Math.min(
            Math.max(next, MIN_SHEET_WIDTH),
            Math.max(MIN_SHEET_WIDTH, window.innerWidth - SHEET_GUTTER)
          )

    widthRef.current = clamped
    setWidth(clamped)

    return clamped
  }

  const startResize = (event: React.PointerEvent<HTMLDivElement>) => {
    const content = contentRef.current

    if (!content || event.button !== 0) {
      return
    }

    event.preventDefault()
    const startWidth = content.getBoundingClientRect().width

    trackPointer(
      event,
      "ew-resize",
      (dx) => resizeTo(startWidth + direction * dx),
      () => storeWidth(widthStorageKey, widthRef.current)
    )
  }

  const resizeWithKeys = (event: React.KeyboardEvent<HTMLDivElement>) => {
    const content = contentRef.current
    /** Which way the edge moves: the width follows it as when dragging. */
    const step =
      event.key === "ArrowLeft" ? -1 : event.key === "ArrowRight" ? 1 : 0

    if (!content || step === 0) {
      return
    }

    event.preventDefault()
    storeWidth(
      widthStorageKey,
      resizeTo(
        content.getBoundingClientRect().width +
          direction * step * KEYBOARD_STEP
      )
    )
  }

  return (
    <SheetPortal>
      <SheetOverlay />
      <SheetPrimitive.Content
        ref={contentRef}
        data-slot="sheet-content"
        className={cn(
          "bg-background data-[state=open]:animate-in data-[state=closed]:animate-out fixed z-50 flex flex-col gap-4 shadow-lg transition ease-in-out data-[state=closed]:duration-300 data-[state=open]:duration-500",
          side === "right" &&
            "data-[state=closed]:slide-out-to-right data-[state=open]:slide-in-from-right inset-y-0 right-0 h-full w-3/4 border-l sm:max-w-sm",
          side === "left" &&
            "data-[state=closed]:slide-out-to-left data-[state=open]:slide-in-from-left inset-y-0 left-0 h-full w-3/4 border-r sm:max-w-sm",
          side === "top" &&
            "data-[state=closed]:slide-out-to-top data-[state=open]:slide-in-from-top inset-x-0 top-0 h-auto border-b",
          side === "bottom" &&
            "data-[state=closed]:slide-out-to-bottom data-[state=open]:slide-in-from-bottom inset-x-0 bottom-0 h-auto border-t",
          className,
          canResize &&
            width !== null &&
            "sm:w-[min(var(--sheet-width),calc(100vw-3rem))] sm:max-w-none"
        )}
        style={
          canResize && width !== null
            ? ({ ...style, "--sheet-width": `${width}px` } as React.CSSProperties)
            : style
        }
        {...props}
      >
        {children}
        <SheetPrimitive.Close className="text-muted-foreground hover:bg-accent hover:text-foreground active:bg-muted focus-visible:ring-ring/50 inline-flex size-6.5 items-center justify-center rounded-md transition-colors outline-none focus-visible:ring-[3px] disabled:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 absolute top-4 right-3">
          <XIcon strokeWidth={1.8} />
          <span className="sr-only">Close</span>
        </SheetPrimitive.Close>
        {canResize && (
          <div
            role="separator"
            aria-orientation="vertical"
            aria-label="Resize"
            tabIndex={0}
            data-slot="sheet-resize-handle"
            className={cn(
              "group absolute inset-y-0 z-20 hidden w-3 cursor-ew-resize touch-none outline-none sm:block",
              side === "right" ? "-left-1.5" : "-right-1.5"
            )}
            onPointerDown={startResize}
            onDoubleClick={() => {
              resizeTo(null)
              storeWidth(widthStorageKey, null)
            }}
            onKeyDown={resizeWithKeys}
          >
            <span className="bg-primary/50 mx-auto block h-full w-0.5 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 group-active:opacity-100" />
          </div>
        )}
      </SheetPrimitive.Content>
    </SheetPortal>
  )
}

function SheetHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-header"
      className={cn("flex flex-col gap-1.5 p-4", className)}
      {...props}
    />
  )
}

function SheetFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-footer"
      className={cn("mt-auto flex flex-col gap-2 p-4", className)}
      {...props}
    />
  )
}

function SheetTitle({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Title>) {
  return (
    <SheetPrimitive.Title
      data-slot="sheet-title"
      className={cn("text-foreground font-semibold", className)}
      {...props}
    />
  )
}

function SheetDescription({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Description>) {
  return (
    <SheetPrimitive.Description
      data-slot="sheet-description"
      className={cn("text-muted-foreground text-sm", className)}
      {...props}
    />
  )
}

export {
  Sheet,
  SheetTrigger,
  SheetClose,
  SheetContent,
  SheetHeader,
  SheetFooter,
  SheetTitle,
  SheetDescription,
}
