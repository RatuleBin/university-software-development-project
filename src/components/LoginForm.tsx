"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Icon } from "@/components/icons";
import { Button, Field, TextInput, useToast } from "@/components/ui";
import { api } from "@/lib/client";

const DEMO = { email: "mahmud.hasan@cityuniversity.ac.bd", password: "city1234" };

export function LoginForm() {
  const router = useRouter();
  const toast = useToast();
  const [email, setEmail] = useState(DEMO.email);
  const [password, setPassword] = useState(DEMO.password);
  const [show, setShow] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await api("/api/auth/login", { method: "POST", body: JSON.stringify({ email, password }) });
      toast.push("Signed in — welcome back", "success");
      router.push("/dashboard");
      router.refresh();
    } catch (err) {
      const message = err instanceof Error ? err.message : "Unable to sign in";
      setError(message);
      toast.push(message, "danger");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="animate-rise rounded-2xl border border-line bg-surface p-7 shadow-[0_1px_2px_rgba(13,27,42,0.04),0_24px_60px_-30px_rgba(11,37,76,0.4)] sm:p-8">
      <div className="flex items-start justify-between gap-4">
        <div>
          <p className="text-[11.5px] font-semibold uppercase tracking-[0.14em] text-brand-600">Faculty sign in</p>
          <h2 className="mt-2 font-display text-[26px] font-semibold leading-tight text-ink">
            Welcome back,
            <span className="block text-muted">teacher</span>
          </h2>
        </div>
        <span className="hidden h-11 w-11 place-items-center rounded-xl border border-line bg-surface-alt text-brand-600 sm:grid">
          <Icon name="lock" className="h-5 w-5" strokeWidth={1.7} />
        </span>
      </div>

      <form onSubmit={submit} className="mt-7 space-y-4">
        <Field label="University email" required>
          <TextInput
            type="email"
            autoComplete="username"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="name@cityuniversity.ac.bd"
            invalid={Boolean(error)}
            required
          />
        </Field>

        <Field label="Password" required>
          <div className="relative">
            <TextInput
              type={show ? "text" : "password"}
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="••••••••"
              className="pr-11"
              invalid={Boolean(error)}
              required
            />
            <button
              type="button"
              onClick={() => setShow((s) => !s)}
              className="absolute right-2 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-md text-muted transition-colors hover:bg-surface-alt hover:text-brand-600"
              aria-label={show ? "Hide password" : "Show password"}
            >
              <Icon name={show ? "lock" : "eye"} className="h-4 w-4" />
            </button>
          </div>
        </Field>

        {error ? (
          <div className="flex items-start gap-2 rounded-xl border border-[#F6D5DA] bg-rose-soft px-3.5 py-2.5 text-[12.5px] font-medium text-rose">
            <Icon name="alert" className="mt-0.5 h-4 w-4 shrink-0" strokeWidth={2} />
            {error}
          </div>
        ) : null}

        <div className="flex items-center justify-between text-[12.5px]">
          <label className="flex cursor-pointer items-center gap-2 font-medium text-muted">
            <input type="checkbox" defaultChecked className="h-3.5 w-3.5 accent-[#d2121a]" />
            Keep me signed in
          </label>
          <span className="font-semibold text-brand-600">Forgot password?</span>
        </div>

        <Button type="submit" size="lg" className="w-full justify-center" loading={busy} iconRight={busy ? undefined : "arrowRight"}>
          {busy ? "Verifying credentials…" : "Sign in to portal"}
        </Button>
      </form>

      <div className="mt-6 rounded-xl border border-dashed border-brand-200 bg-brand-50/60 p-4">
        <p className="flex items-center gap-1.5 text-[11.5px] font-semibold uppercase tracking-[0.1em] text-brand-700">
          <Icon name="info" className="h-3.5 w-3.5" strokeWidth={2} />
          Demo credentials
        </p>
        <dl className="mt-2 space-y-1 font-mono text-[12px] text-brand-800">
          <div className="flex gap-2">
            <dt className="text-brand-600/70">email</dt>
            <dd className="truncate">{DEMO.email}</dd>
          </div>
          <div className="flex gap-2">
            <dt className="text-brand-600/70">password</dt>
            <dd>{DEMO.password}</dd>
          </div>
        </dl>
        <button
          type="button"
          onClick={() => {
            setEmail(DEMO.email);
            setPassword(DEMO.password);
            setError(null);
          }}
          className="mt-3 inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-600 hover:text-brand-800"
        >
          <Icon name="refresh" className="h-3.5 w-3.5" strokeWidth={2} />
          Fill demo account
        </button>
      </div>

      <p className="mt-6 flex items-center justify-center gap-2 text-center text-[11.5px] text-faint">
        <Icon name="shield" className="h-4 w-4 shrink-0 text-brand-500" strokeWidth={1.9} />
        cityuniversity.ac.bd faculty identity service · Sessions expire after 12 hours
      </p>
    </div>
  );
}
