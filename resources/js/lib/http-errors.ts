/** Whether a request made with useHttp was refused for coming too often. */
export function isTooManyRequests(error: unknown): boolean {
    return (
        error instanceof Error &&
        'response' in error &&
        (error.response as { status?: number } | undefined)?.status === 429
    );
}
