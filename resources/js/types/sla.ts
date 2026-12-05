/** An SLA policy, as the settings page edits it. */
export type SlaPolicy = {
    id: string;
    name: string;
    is_default: boolean;
    /** Counted in this schedule's hours, or around the clock when null. */
    work_schedule_id: string | null;
    timezone: string;
    /** Minutes to a first response and to resolution, by priority id. */
    targets: Record<
        string,
        { response: number | null; resolution: number | null }
    >;
    customer_ids: string[];
};
