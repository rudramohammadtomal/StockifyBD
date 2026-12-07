# WC-020 · Local Meta measurement

Base adb53a8 on feat/WC-032-shopping-experience. Owner selected first staff confirmation of sourcing and availability for COD Purchase. Commit aa031e9 implements that server-side milestone in the local marketing queue. Notice version 2 requires renewed opt-in before an older grant can qualify for Purchase. The catalog identifier uses the Woo variation ID when present, otherwise the product ID. Value is the confirmed BDT order total including shipping.

The offline marketing suite ran with powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/test-hpos.ps1 -Marketing and exited 0. A sourced order failed confirmation until availability was verified. Confirmation yielded one BDT 1,070 Purchase. Repeated confirmation, packing, explicit event replay and a later synthetic delivery-related order save preserved the event ID and payload. The order remained unpaid. Capture, erasure, opt-out and restore regressions passed. No carrier or Meta endpoint was called.

Remaining scope is the browser/server mock for other events, event identity parity and transport verification. No live configuration or transmission is authorized.
