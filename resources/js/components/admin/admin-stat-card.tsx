import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export function AdminStatCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: number | string;
    hint?: string;
}) {
    return (
        <Card className="gap-3 rounded-3xl border-border/70 py-5">
            <CardHeader className="px-5">
                <p className="text-sm text-muted-foreground">{label}</p>
                <CardTitle className="text-3xl font-semibold tracking-tight">
                    {value}
                </CardTitle>
            </CardHeader>
            {hint ? (
                <CardContent className="px-5 text-xs text-muted-foreground">
                    {hint}
                </CardContent>
            ) : null}
        </Card>
    );
}
