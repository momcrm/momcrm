import { addDays, today } from '@/lib/dates';
import type { ContractItem, ContractStatus, Tone } from '@/types';

const ENDS_SOON_DAYS = 30;

export const contractStatusTones: Record<ContractStatus, Tone> = {
    draft: 'neutral',
    pending: 'warning',
    active: 'success',
    expired: 'neutral',
    cancelled: 'destructive',
};

/**
 * Whether an active contract's end date falls within the next 30 days.
 */
export function contractEndsSoon(contract: ContractItem): boolean {
    return (
        contract.status === 'active' &&
        contract.ends_on !== null &&
        contract.ends_on >= today() &&
        contract.ends_on <= addDays(today(), ENDS_SOON_DAYS)
    );
}
