import * as DialogPrimitive from "@radix-ui/react-dialog"
import { XIcon } from "lucide-react"
import * as React from "react"

import { trackPointer } from "@/lib/pointer"
import { cn } from "@/lib/utils"

function Dialog({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Root>) {
  return <DialogPrimitive.Root data-slot="dialog" {...props} />
}

function DialogTrigger({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Trigger>) {
  return <DialogPrimitive.Trigger data-slot="dialog-trigger" {...props} />
}

function DialogPortal({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Portal>) {
  return <DialogPrimitive.Portal data-slot="dialog-portal" {...props} />
}

function DialogClose({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Close>) {
  return <DialogPrimitive.Close data-slot="dialog-close" {...props} />
}

function DialogOverlay({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Overlay>) {
  return (
    <DialogPrimitive.Overlay
      data-slot="dialog-overlay"
      className={cn(
        "data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 fixed inset-0 z-50 bg-[rgb(24_22_19/0.28)] dark:bg-black/55",
        className
      )}
      {...props}
    />
  )
}

type Position = { left: number; top: number }
type Size = { width: number; height: number }

/** Which edges a resize handle moves: -1 the left/top, 1 the right/bottom. */
type Edges = { x: -1 | 0 | 1; y: -1 | 0 | 1 }

const MIN_WIDTH = 320
const MIN_HEIGHT = 160
/** How much of a dragged dialog must stay on screen, so it can be grabbed back. */
const KEEP_VISIBLE = 80
const VIEWPORT_GUTTER = 8

const RESIZE_HANDLES: Array<{ edges: Edges; cursor: string; className: string }> = [
  { edges: { x: 0, y: -1 }, cursor: "ns-resize", className: "inset-x-3 top-0 h-1.5" },
  { edges: { x: 0, y: 1 }, cursor: "ns-resize", className: "inset-x-3 bottom-0 h-1.5" },
  { edges: { x: -1, y: 0 }, cursor: "ew-resize", className: "inset-y-3 left-0 w-1.5" },
  { edges: { x: 1, y: 0 }, cursor: "ew-resize", className: "inset-y-3 right-0 w-1.5" },
  { edges: { x: -1, y: -1 }, cursor: "nwse-resize", className: "top-0 left-0 size-3" },
  { edges: { x: 1, y: -1 }, cursor: "nesw-resize", className: "top-0 right-0 size-3" },
  { edges: { x: -1, y: 1 }, cursor: "nesw-resize", className: "bottom-0 left-0 size-3" },
  { edges: { x: 1, y: 1 }, cursor: "nwse-resize", className: "right-0 bottom-0 size-3" },
]

/**
 * Where a drag may start: the title, its description, their header, or a
 * custom header marked with `data-dialog-drag-handle`.
 */
const DRAG_HANDLE =
  "[data-slot=dialog-header],[data-slot=dialog-title],[data-slot=dialog-description],[data-dialog-drag-handle]"
const INTERACTIVE =
  "button,a,input,textarea,select,[role=button],[contenteditable=true]"

function clamp(value: number, min: number, max: number): number {
  return Math.min(Math.max(value, min), Math.max(min, max))
}

/**
 * gr8r's dialog header: the title with its description 2px beneath it, and the
 * close button centred on that pair (or on the title alone when there is no
 * description). Works whether the title and description sit directly in the
 * content or inside a DialogHeader.
 *
 * The dialog can be moved by its title and resized from any edge or corner;
 * pass `draggable={false}` or `resizable={false}` to keep it in place. Put
 * what sits between the title and the footer in a DialogBody, so only that
 * part scrolls.
 */
function DialogContent({
  className,
  children,
  style,
  onPointerDown,
  draggable = true,
  resizable = true,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Content> & {
  draggable?: boolean
  resizable?: boolean
}) {
  const contentRef = React.useRef<HTMLDivElement>(null)
  const [position, setPosition] = React.useState<Position | null>(null)
  const [size, setSize] = React.useState<Size | null>(null)

  const startDrag = (event: React.PointerEvent<HTMLDivElement>) => {
    onPointerDown?.(event)
    const target = event.target as HTMLElement
    const content = contentRef.current

    if (
      !draggable ||
      !content ||
      event.button !== 0 ||
      event.defaultPrevented ||
      !target.closest(DRAG_HANDLE) ||
      target.closest(INTERACTIVE)
    ) {
      return
    }

    event.preventDefault()
    const start = content.getBoundingClientRect()

    trackPointer(event, "grabbing", (dx, dy) =>
      setPosition({
        left: clamp(
          start.left + dx,
          KEEP_VISIBLE - start.width,
          window.innerWidth - KEEP_VISIBLE
        ),
        top: clamp(start.top + dy, 0, window.innerHeight - KEEP_VISIBLE),
      })
    )
  }

  const startResize = (
    event: React.PointerEvent<HTMLDivElement>,
    edges: Edges,
    cursor: string
  ) => {
    const content = contentRef.current

    if (!content || event.button !== 0) {
      return
    }

    event.preventDefault()
    event.stopPropagation()
    const start = content.getBoundingClientRect()
    const maxWidth = window.innerWidth - VIEWPORT_GUTTER * 2
    const maxHeight = window.innerHeight - VIEWPORT_GUTTER * 2
    const minWidth = Math.min(MIN_WIDTH, start.width)
    const minHeight = Math.min(MIN_HEIGHT, start.height)

    trackPointer(event, cursor, (dx, dy) => {
      const width =
        edges.x === 0
          ? start.width
          : clamp(start.width + edges.x * dx, minWidth, maxWidth)
      const height =
        edges.y === 0
          ? start.height
          : clamp(start.height + edges.y * dy, minHeight, maxHeight)

      setSize({ width, height })
      setPosition({
        left: edges.x === -1 ? start.right - width : start.left,
        top: edges.y === -1 ? start.bottom - height : start.top,
      })
    })
  }

  return (
    <DialogPortal data-slot="dialog-portal">
      <DialogOverlay />
      <DialogPrimitive.Content
        ref={contentRef}
        data-slot="dialog-content"
        data-draggable={draggable || undefined}
        className={cn(
          "data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 flex max-h-[calc(100dvh-2rem)] w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] flex-col gap-3.5 overflow-y-auto rounded-[12px] bg-card p-4 pt-3.5 shadow-pop transition-none duration-200 sm:max-w-lg [&>form]:flex [&>form]:min-h-0 [&>form]:flex-col [&>[data-slot=dialog-title]+[data-slot=dialog-description]]:-mt-3 [&>[data-slot=dialog-title]]:pr-9 [&>[data-slot=dialog-description]]:pr-9 [&:has(>[data-slot=dialog-title]+[data-slot=dialog-description]:not(.sr-only))>[data-slot=dialog-close-button]]:top-[21.5px] [&:has(>[data-slot=dialog-header]>[data-slot=dialog-description]:not(.sr-only))>[data-slot=dialog-close-button]]:top-[21.5px] data-draggable:[&_[data-slot=dialog-header]]:cursor-grab data-draggable:[&_[data-slot=dialog-title]]:cursor-grab data-draggable:[&_[data-slot=dialog-description]]:cursor-grab data-draggable:[&_[data-dialog-drag-handle]]:cursor-grab",
          className
        )}
        style={{
          ...style,
          ...(position && {
            left: position.left,
            top: position.top,
            translate: "none",
          }),
          ...(size && {
            width: size.width,
            height: size.height,
            maxWidth: "none",
            maxHeight: "none",
          }),
        }}
        onPointerDown={startDrag}
        {...props}
      >
        {children}
        <DialogPrimitive.Close data-slot="dialog-close-button" className="text-muted-foreground hover:bg-accent hover:text-foreground active:bg-muted focus-visible:ring-ring/50 inline-flex size-6.5 items-center justify-center rounded-md transition-colors outline-none focus-visible:ring-[3px] disabled:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 absolute top-[11.5px] right-4">
          <XIcon strokeWidth={1.8} />
          <span className="sr-only">Close</span>
        </DialogPrimitive.Close>
        {resizable &&
          RESIZE_HANDLES.map(({ edges, cursor, className: handleClassName }) => (
            <div
              key={`${edges.x}${edges.y}`}
              aria-hidden
              data-slot="dialog-resize-handle"
              className={cn("absolute z-20 hidden touch-none sm:block", handleClassName)}
              style={{ cursor }}
              onPointerDown={(event) => startResize(event, edges, cursor)}
            />
          ))}
      </DialogPrimitive.Content>
    </DialogPortal>
  )
}

/**
 * The part of a dialog between its title and its footer. It scrolls on its
 * own when the dialog is too short for it, keeping the title and the footer
 * in view. Its padding leaves room for focus rings; it sets no bottom margin
 * so a parent's `space-y-*` still spaces it from the footer.
 */
function DialogBody({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-body"
      className={cn(
        "-mx-4 -mt-1 min-h-0 flex-1 overflow-y-auto px-4 py-1",
        className
      )}
      {...props}
    />
  )
}

function DialogHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-header"
      className={cn("flex shrink-0 flex-col gap-0.5 pr-9 text-left", className)}
      {...props}
    />
  )
}

function DialogFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-footer"
      className={cn(
        "-mx-4 -mb-4 mt-0.5 flex shrink-0 flex-col-reverse gap-2 rounded-b-[12px] border-t px-4 py-3 sm:flex-row sm:items-center sm:justify-end",
        className
      )}
      {...props}
    />
  )
}

function DialogTitle({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Title>) {
  return (
    <DialogPrimitive.Title
      data-slot="dialog-title"
      className={cn("text-title leading-[1.45] font-semibold", className)}
      {...props}
    />
  )
}

function DialogDescription({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Description>) {
  return (
    <DialogPrimitive.Description
      data-slot="dialog-description"
      className={cn("text-soft-foreground text-ui leading-[1.45]", className)}
      {...props}
    />
  )
}

export {
  Dialog,
  DialogBody,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogOverlay,
  DialogPortal,
  DialogTitle,
  DialogTrigger,
}
