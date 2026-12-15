import { createHmac, randomBytes, scryptSync, timingSafeEqual } from "node:crypto";
import { cookies } from "next/headers";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { teachers, type Teacher } from "@/db/schema";

export const SESSION_COOKIE = "cu_portal_session";
const SECRET = process.env.SESSION_SECRET ?? "city-university-bd-portal-dev-secret";
const SESSION_TTL_MS = 1000 * 60 * 60 * 12; // 12 hours

export function hashPassword(password: string): string {
  const salt = randomBytes(16).toString("hex");
  const derived = scryptSync(password, salt, 32).toString("hex");
  return `${salt}:${derived}`;
}

export function verifyPassword(password: string, stored: string): boolean {
  const [salt, hash] = stored.split(":");
  if (!salt || !hash) return false;
  const derived = scryptSync(password, salt, 32);
  const expected = Buffer.from(hash, "hex");
  if (derived.length !== expected.length) return false;
  return timingSafeEqual(derived, expected);
}

function sign(value: string): string {
  return createHmac("sha256", SECRET).update(value).digest("base64url");
}

export function createSessionToken(teacherId: number): string {
  const payload = Buffer.from(
    JSON.stringify({ sub: teacherId, exp: Date.now() + SESSION_TTL_MS }),
  ).toString("base64url");
  return `${payload}.${sign(payload)}`;
}

export function readSessionToken(token: string | undefined | null): { sub: number; exp: number } | null {
  if (!token) return null;
  const [payload, signature] = token.split(".");
  if (!payload || !signature) return null;
  const expected = sign(payload);
  const a = Buffer.from(signature);
  const b = Buffer.from(expected);
  if (a.length !== b.length || !timingSafeEqual(a, b)) return null;
  try {
    const parsed = JSON.parse(Buffer.from(payload, "base64url").toString("utf8")) as {
      sub: number;
      exp: number;
    };
    if (!parsed.sub || parsed.exp < Date.now()) return null;
    return parsed;
  } catch {
    return null;
  }
}

export type SessionTeacher = Pick<
  Teacher,
  "id" | "name" | "email" | "designation" | "department" | "phone" | "officeRoom" | "initials" | "bio"
>;

export async function getServerSession(): Promise<SessionTeacher | null> {
  const store = await cookies();
  const token = store.get(SESSION_COOKIE)?.value;
  const payload = readSessionToken(token);
  if (!payload) return null;

  const rows = await db
    .select({
      id: teachers.id,
      name: teachers.name,
      email: teachers.email,
      designation: teachers.designation,
      department: teachers.department,
      phone: teachers.phone,
      officeRoom: teachers.officeRoom,
      initials: teachers.initials,
      bio: teachers.bio,
    })
    .from(teachers)
    .where(eq(teachers.id, payload.sub))
    .limit(1);

  return rows[0] ?? null;
}

export async function setSessionCookie(teacherId: number) {
  const store = await cookies();
  store.set(SESSION_COOKIE, createSessionToken(teacherId), {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: SESSION_TTL_MS / 1000,
  });
}

export async function clearSessionCookie() {
  const store = await cookies();
  store.set(SESSION_COOKIE, "", { httpOnly: true, path: "/", maxAge: 0 });
}
