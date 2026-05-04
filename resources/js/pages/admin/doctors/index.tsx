import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';
import DoctorController from '@/actions/App/Http/Controllers/Admin/DoctorController';
import { index as doctorsIndex, show as doctorsShow, edit as doctorsEdit } from '@/routes/admin/doctors';

type DoctorRow = {
    id: number;
    full_name: string | null;
    email: string | null;
    phone: string | null;
    city: string | null;
    speciality: string | null;
    license_number: string | null;
    years_experience: string | null;
    rating: string;
    reviews_count: number;
    is_available: boolean;
    moderation_status: string;
    bookings_count: number;
};

type Props = {
    doctors: Paginated<DoctorRow>;
    filters: {
        search: string;
        city: string;
        specialty_id: number | null;
        moderation_status: string;
    };
    specialities: Array<{ id: number; name: string }>;
    cities: string[];
    stats: Record<string, number>;
};

export default function DoctorsIndex({ doctors, filters, specialities, cities, stats }: Props) {
    const form = useForm({
        search: filters.search ?? '',
        city: filters.city ?? '',
        specialty_id: filters.specialty_id ? String(filters.specialty_id) : 'all',
        moderation_status: filters.moderation_status ?? 'all',
    });

    function submit() {
        router.get(
            doctorsIndex().url,
            {
                search: form.data.search || undefined,
                city: form.data.city === 'all' ? undefined : form.data.city || undefined,
                specialty_id: form.data.specialty_id === 'all' ? undefined : form.data.specialty_id,
                moderation_status:
                    form.data.moderation_status === 'all'
                        ? undefined
                        : form.data.moderation_status,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    function reset() {
        form.setData({
            search: '',
            city: 'all',
            specialty_id: 'all',
            moderation_status: 'all',
        });

        router.get(doctorsIndex().url, {}, { preserveState: true, preserveScroll: true });
    }

    return (
        <>
            <Head title="Doctors" />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Admin / Doctors</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Doctors directory</h1>
                    <p className="text-sm text-muted-foreground">
                        Review registrations, moderate submissions, and inspect doctor activity.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total doctors" value={stats.total} />
                    <AdminStatCard label="Approved" value={stats.approved} />
                    <AdminStatCard label="Pending" value={stats.pending} />
                    <AdminStatCard label="Available" value={stats.available} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5">
                        <CardTitle>Filters</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3 px-5 md:grid-cols-2 xl:grid-cols-5">
                        <div className="relative xl:col-span-2">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={form.data.search}
                                onChange={(event) => form.setData('search', event.target.value)}
                                placeholder="Search name, email, license..."
                                className="pl-9"
                            />
                        </div>

                        <Select value={form.data.city || 'all'} onValueChange={(value) => form.setData('city', value)}>
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="All cities" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All cities</SelectItem>
                                {cities.map((city) => (
                                    <SelectItem key={city} value={city}>{city}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={form.data.specialty_id} onValueChange={(value) => form.setData('specialty_id', value)}>
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="All specialities" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All specialities</SelectItem>
                                {specialities.map((speciality) => (
                                    <SelectItem key={speciality.id} value={String(speciality.id)}>{speciality.name}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select value={form.data.moderation_status} onValueChange={(value) => form.setData('moderation_status', value)}>
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="All statuses" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All statuses</SelectItem>
                                <SelectItem value="pending">Pending</SelectItem>
                                <SelectItem value="approved">Approved</SelectItem>
                                <SelectItem value="rejected">Rejected</SelectItem>
                            </SelectContent>
                        </Select>

                        <div className="flex gap-2 xl:col-span-5">
                            <Button onClick={submit}>Apply filters</Button>
                            <Button variant="outline" onClick={reset}>Reset</Button>
                        </div>
                    </CardContent>
                </Card>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5">
                        <CardTitle>Doctors</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-5 px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Doctor</TableHead>
                                    <TableHead>Speciality</TableHead>
                                    <TableHead>City</TableHead>
                                    <TableHead>Availability</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Bookings</TableHead>
                                    <TableHead className="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {doctors.data.map((doctor) => (
                                    <TableRow key={doctor.id}>
                                        <TableCell>
                                            <div>
                                                <div className="font-medium">{doctor.full_name}</div>
                                                <div className="text-xs text-muted-foreground">{doctor.email}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell>{doctor.speciality ?? '-'}</TableCell>
                                        <TableCell>{doctor.city ?? '-'}</TableCell>
                                        <TableCell>
                                            <AdminStatusBadge value={doctor.is_available ? 'approved' : 'pending'} />
                                        </TableCell>
                                        <TableCell>
                                            <AdminStatusBadge value={doctor.moderation_status} />
                                        </TableCell>
                                        <TableCell>{doctor.bookings_count}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button variant="outline" size="sm" asChild>
                                                    <Link href={doctorsShow(doctor.id)}>View</Link>
                                                </Button>
                                                <Button variant="outline" size="sm" asChild>
                                                    <Link href={doctorsEdit(doctor.id)}>Edit</Link>
                                                </Button>
                                                <form {...DoctorController.approve.form(doctor.id)}>
                                                    <Button size="sm" type="submit">Approve</Button>
                                                </form>
                                                <form {...DoctorController.reject.form(doctor.id)}>
                                                    <Button size="sm" variant="destructive" type="submit">Reject</Button>
                                                </form>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>

                        <AdminPagination links={doctors.links} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
