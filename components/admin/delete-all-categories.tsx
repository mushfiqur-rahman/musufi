"use client";

import { useActionState, useState } from "react";
import { deleteAllCategoriesAction } from "@/app/admin/actions/products";
import { DELETE_ALL_PHRASE } from "@/lib/danger";
import { bn } from "@/lib/site";
import type { ActionResult } from "@/lib/validate";

/** Owner-only: removes every category and product. The owner must type a phrase to confirm. */
export function DeleteAllCategories({ categories, products }: { categories: number; products: number }) {
  const [armed, setArmed] = useState(false);
  const [typed, setTyped] = useState("");
  const [state, action, pending] = useActionState<ActionResult | null, FormData>(deleteAllCategoriesAction, null);
  const ready = typed.trim() === DELETE_ALL_PHRASE;

  return (
    <form action={action} className="danger-zone">
      {categories === 0 ? null : !armed ? (
        <button type="button" className="btn btn-ghost danger" onClick={() => setArmed(true)}>সব ক্যাটাগরি মুছুন</button>
      ) : (
        <>
          <p>
            <b>সাবধান:</b> {bn(categories)}টি ক্যাটাগরি ও তার ভেতরের {bn(products)}টি পণ্য (ছবিসহ) স্থায়ীভাবে মুছে যাবে। এটি আর ফেরানো যাবে না।
            যেসব পণ্যের অর্ডার হয়েছে সেগুলো মোছা হবে না, লুকিয়ে রাখা হবে।
          </p>
          <div className="field">
            <label htmlFor="delete-all-confirm">নিশ্চিত করতে লিখুন: <b>{DELETE_ALL_PHRASE}</b></label>
            <input id="delete-all-confirm" name="confirm" value={typed} onChange={(e) => setTyped(e.target.value)} autoComplete="off" />
          </div>
          <button type="submit" className="btn btn-primary danger-fill" disabled={!ready || pending}>{pending ? "মুছছে..." : "সব মুছে ফেলুন"}</button>
          <button type="button" className="btn btn-ghost" onClick={() => { setArmed(false); setTyped(""); }}>না</button>
        </>
      )}
      {state && <p className={`notice ${state.ok ? "ok" : "bad"}`} role="status">{state.message}</p>}
    </form>
  );
}
