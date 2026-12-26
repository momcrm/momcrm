import { Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { edit as editBilling } from '@/routes/billing';

/** Where whoever sends confirms that the segment agreed to be emailed. */
export function MarketingConsent({
    id,
    checked,
    onChange,
    error,
}: {
    id: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    error?: string;
}) {
    return (
        <div className="space-y-1.5">
            <div className="flex items-start gap-2">
                <Checkbox
                    id={id}
                    className="mt-0.5"
                    checked={checked}
                    onCheckedChange={(value) => onChange(value === true)}
                    aria-invalid={Boolean(error)}
                    data-test="marketing-consent-checkbox"
                />
                <Label htmlFor={id} className="leading-snug font-normal">
                    Everyone in this segment agreed to get marketing emails from
                    us. The list was not bought, rented or collected from other
                    websites.
                </Label>
            </div>
            <InputError message={error} />
        </div>
    );
}

/** Says that the team's marketing emails wait for a postal address. */
export function MissingPostalAddress({ canManage }: { canManage: boolean }) {
    return (
        <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
            Every marketing email shows your postal address, and your team has
            none yet, so nothing is sent.{' '}
            {canManage ? (
                <Link href={editBilling()} className="underline">
                    Add it in Settings → Billing
                </Link>
            ) : (
                'An owner or admin can add it in Settings → Billing.'
            )}
        </p>
    );
}
