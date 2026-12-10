"use client";

import { useActionState, useState } from "react";
import { deleteCategoryAction } from "@/app/admin/actions/products";
import type { ActionResult } from "@/lib/validate";

/** Two-step delete: first click asks, second click deletes. Only empty categories can go. */
export function DeleteCategory({ id, label, products }: { id: number; label: string; products: number }) {
  const [armed, setArmed] = useState(false);
  const [state, action, pending] = useActionState<ActionResult | null, FormData>(deleteCategoryAction, null);

  return (
    <form action={action} className="danger-zone">
      <input type="hidden" name="id" value={id} />
      <input type="hidden" name="label" value={label} />
      {!armed ? (
        <button type="button" className="btn btn-ghost danger" onClick={() => setArmed(true)}>ক্যাটাগরি মুছুন</button>
      ) : products > 0 ? (
        <>
          <p>“{label}”-এ এখনও পণ্য আছে। আগে পণ্যগুলো অন্য ক্যাটাগরিতে সরান বা মুছুন, অথবা ক্যাটাগরিটি লুকিয়ে রাখুন।</p>
          <button type="button" className="btn btn-ghost" onClick={() => setArmed(false)}>ঠিক আছে</button>
        </>
      ) : (
        <>
          <p>“{label}” স্থায়ীভাবে মুছে যাবে। মেনুতে থাকলে সেখান থেকেও সরে যাবে।</p>
          <button type="submit" className="btn btn-primary danger-fill" disabled={pending}>{pending ? "মুছছে..." : "হ্যাঁ, মুছে ফেলুন"}</button>
          <button type="button" className="btn btn-ghost" onClick={() => setArmed(false)}>না</button>
        </>
      )}
      {state && !state.ok && <p className="notice bad" role="status">{state.message}</p>}
    </form>
  );
}
