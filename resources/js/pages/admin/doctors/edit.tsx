import { Form, Head } from '@inertiajs/react';
import DoctorController from '@/actions/App/Http/Controllers/Admin/DoctorController';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Props = {
    doctor: {
        id: number;
        full_name: string | null;
        email: string | null;
        phone: string | null;
        specialty_id: number | null;
        license_number: string | null;
        years_experience: string | null;
        phone_public: string | null;
        bio: string | null;
        address: string | null;
        city: string | null;
        is_available: boolean;
    };
    specialities: Array<{ id: number; name: string }>;
};

const textareaClassName =
    'border-input placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 flex min-h-28 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]';

export default function DoctorEdit({ doctor, specialities }: Props) {
    return (
        <>
            <Head title={`Edit ${doctor.full_name ?? 'doctor'}`} />

            <Card className="rounded-3xl py-5">
                <CardHeader className="px-5">
                    <CardTitle>Edit doctor</CardTitle>
                </CardHeader>
                <CardContent className="px-5">
                    <Form {...DoctorController.update.form(doctor.id)} className="grid gap-5 md:grid-cols-2">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Full name" name="full_name" defaultValue={doctor.full_name ?? ''} error={errors.full_name} />
                                <Field label="Email" name="email" type="email" defaultValue={doctor.email ?? ''} error={errors.email} />
                                <Field label="Phone" name="phone" defaultValue={doctor.phone ?? ''} error={errors.phone} />
                                <div className="grid gap-2">
                                    <Label>Speciality</Label>
                                    <select
                                        name="specialty_id"
                                        defaultValue={doctor.specialty_id ?? ''}
                                        className={textareaClassName.replace('min-h-28 ', '').replace('py-2', 'py-2.5')}
                                    >
                                        <option value="">No speciality</option>
                                        {specialities.map((speciality) => (
                                            <option key={speciality.id} value={speciality.id}>{speciality.name}</option>
                                        ))}
                                    </select>
                                    {errors.specialty_id ? <p className="text-sm text-destructive">{errors.specialty_id}</p> : null}
                                </div>
                                <Field label="License number" name="license_number" defaultValue={doctor.license_number ?? ''} error={errors.license_number} />
                                <Field label="Years of experience" name="years_experience" defaultValue={doctor.years_experience ?? ''} error={errors.years_experience} />
                                <Field label="Public phone" name="phone_public" defaultValue={doctor.phone_public ?? ''} error={errors.phone_public} />
                                <Field label="City" name="city" defaultValue={doctor.city ?? ''} error={errors.city} />

                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="address">Address</Label>
                                    <textarea id="address" name="address" defaultValue={doctor.address ?? ''} className={textareaClassName} />
                                    {errors.address ? <p className="text-sm text-destructive">{errors.address}</p> : null}
                                </div>

                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="bio">Bio</Label>
                                    <textarea id="bio" name="bio" defaultValue={doctor.bio ?? ''} className={textareaClassName} />
                                    {errors.bio ? <p className="text-sm text-destructive">{errors.bio}</p> : null}
                                </div>

                                <div className="grid gap-2">
                                    <Label>Availability</Label>
                                    <select
                                        name="is_available"
                                        defaultValue={doctor.is_available ? '1' : '0'}
                                        className={textareaClassName.replace('min-h-28 ', '').replace('py-2', 'py-2.5')}
                                    >
                                        <option value="1">Available</option>
                                        <option value="0">Unavailable</option>
                                    </select>
                                    {errors.is_available ? <p className="text-sm text-destructive">{errors.is_available}</p> : null}
                                </div>

                                <div className="md:col-span-2 flex gap-3">
                                    <Button type="submit" disabled={processing}>Save changes</Button>
                                </div>
                            </>
                        )}
                    </Form>
                </CardContent>
            </Card>
        </>
    );
}

function Field({ label, name, defaultValue, error, type = 'text' }: { label: string; name: string; defaultValue: string; error?: string; type?: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} defaultValue={defaultValue} />
            {error ? <p className="text-sm text-destructive">{error}</p> : null}
        </div>
    );
}
