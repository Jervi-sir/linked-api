import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import CenterController from '@/actions/App/Http/Controllers/Admin/CenterController';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';
import { edit as centersEdit, index as centersIndex, show as centersShow } from '@/routes/admin/centers';

type CenterRow = {
    id: number;
    name: string;
    manager_name: string | null;
    email: string | null;
    type: string;
    city: string | null;
    rating: string;
    reviews_count: number;
    is_active: boolean;
    moderation_status: string;
    bookings_count: number;
};

type Props = {
    centers: Paginated<CenterRow>;
    filters: { search: string; city: string; type: string; moderation_status: string };
    cities: string[];
    types: string[];
    stats: Record<string, number>;
};

export default function CentersIndex({ centers, filters, cities, types, stats }: Props) {
    const form = useForm({
        search: filters.search ?? '',
        city: filters.city ?? 'all',
        type: filters.type ?? 'all',
        moderation_status: filters.moderation_status ?? 'all',
    });

    function submit() {
        router.get(
            centersIndex().url,
            {
                search: form.data.search || undefined,
                city: form.data.city === 'all' ? undefined : form.data.city,
                type: form.data.type === 'all' ? undefined : form.data.type,
                moderation_status: form.data.moderation_status === 'all' ? undefined : form.data.moderation_status,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Centers" />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Admin / Centers</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Centers directory</h1>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total centers" value={stats.total} />
                    <AdminStatCard label="Approved" value={stats.approved} />
                    <AdminStatCard label="Pending" value={stats.pending} />
                    <AdminStatCard label="Active" value={stats.active} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Filters</CardTitle></CardHeader>
                    <CardContent className="grid gap-3 px-5 md:grid-cols-2 xl:grid-cols-5">
                        <div className="relative xl:col-span-2">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={form.data.search} onChange={(event) => form.setData('search', event.target.value)} placeholder="Search center, manager, license..." className="pl-9" />
                        </div>
                        <select name="city" value={form.data.city} onChange={(event) => form.setData('city', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs">
                            <option value="all">All cities</option>
                            {cities.map((city) => <option key={city} value={city}>{city}</option>)}
                        </select>
                        <select name="type" value={form.data.type} onChange={(event) => form.setData('type', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs">
                            <option value="all">All types</option>
                            {types.map((type) => <option key={type} value={type}>{type}</option>)}
                        </select>
                        <select name="moderation_status" value={form.data.moderation_status} onChange={(event) => form.setData('moderation_status', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs">
                            <option value="all">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <div className="flex gap-2 xl:col-span-5">
                            <Button onClick={submit}>Apply filters</Button>
                            <Button variant="outline" onClick={() => router.get(centersIndex().url, {}, { preserveState: true, preserveScroll: true })}>Reset</Button>
                        </div>
                    </CardContent>
                </Card>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Centers</CardTitle></CardHeader>
                    <CardContent className="space-y-5 px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Center</TableHead>
                                    <TableHead>Manager</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>City</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Bookings</TableHead>
                                    <TableHead className="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {centers.data.map((center) => (
                                    <TableRow key={center.id}>
                                        <TableCell>
                                            <div className="font-medium">{center.name}</div>
                                            <div className="text-xs text-muted-foreground">{center.email}</div>
                                        </TableCell>
                                        <TableCell>{center.manager_name ?? '-'}</TableCell>
                                        <TableCell className="capitalize">{center.type.replace('_', ' ')}</TableCell>
                                        <TableCell>{center.city ?? '-'}</TableCell>
                                        <TableCell><AdminStatusBadge value={center.moderation_status} /></TableCell>
                                        <TableCell>{center.bookings_count}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button variant="outline" size="sm" asChild><Link href={centersShow(center.id)}>View</Link></Button>
                                                <Button variant="outline" size="sm" asChild><Link href={centersEdit(center.id)}>Edit</Link></Button>
                                                <form {...CenterController.approve.form(center.id)}><Button size="sm" type="submit">Approve</Button></form>
                                                <form {...CenterController.reject.form(center.id)}><Button size="sm" variant="destructive" type="submit">Reject</Button></form>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <AdminPagination links={centers.links} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
