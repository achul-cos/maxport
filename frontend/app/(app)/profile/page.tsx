import type { Metadata } from "next";
import { DeleteAccountForm, PasswordForm, ProfileForm } from "@/components/profile/profile-forms";
import { requireUser } from "@/lib/dal";

export const metadata: Metadata = { title: "Profile" };

export default async function ProfilePage() {
  const user = await requireUser("/profile");

  return (
    <div className="max-w-2xl space-y-8">
      <h1 className="text-3xl font-extrabold">Profile</h1>

      <section className="card p-6">
        <h2 className="font-bold">Profile information</h2>
        <div className="mt-5">
          <ProfileForm name={user.name ?? ""} email={user.email ?? ""} />
        </div>
      </section>

      <section className="card p-6">
        <h2 className="font-bold">{user.hasPassword ? "Update password" : "Set a password"}</h2>
        <div className="mt-5">
          <PasswordForm hasPassword={user.hasPassword} />
        </div>
      </section>

      <section className="card border-danger-100 p-6">
        <h2 className="font-bold text-danger-700">Delete account</h2>
        <div className="mt-5">
          <DeleteAccountForm hasPassword={user.hasPassword} />
        </div>
      </section>
    </div>
  );
}
