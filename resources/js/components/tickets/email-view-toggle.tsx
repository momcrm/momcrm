import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';

export type EmailView = 'email' | 'text';

/**
 * Switches a ticket's description between the email that opened the ticket,
 * as it was sent, and its text.
 */
export default function EmailViewToggle({
    value,
    onChange,
    className,
}: {
    value: EmailView;
    onChange: (view: EmailView) => void;
    className?: string;
}) {
    return (
        <ToggleGroup
            type="single"
            variant="segmented"
            value={value}
            onValueChange={(view) => view && onChange(view as EmailView)}
            aria-label="How the description is shown"
            className={className}
        >
            <ToggleGroupItem value="email">Email</ToggleGroupItem>
            <ToggleGroupItem value="text">Text</ToggleGroupItem>
        </ToggleGroup>
    );
}
