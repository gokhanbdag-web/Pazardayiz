"""Loopback-only acceptance mailbox. No outbound delivery."""
from aiosmtpd.controller import Controller
from pathlib import Path
from threading import Event
import os

root = Path(os.environ["PZ_TEST_RELEASE"])


class Mailbox:
    async def handle_DATA(self, server, session, envelope):
        if envelope.rcpt_tos != ["first@example.invalid"]:
            return "550 unknown recipient"
        if b"Administrator registration completed. MFA is active." not in envelope.content:
            return "550 unexpected content"
        with (root / "receipts").open("a") as out:
            out.write("received\n")
        return "250 accepted"


controller = Controller(Mailbox(), hostname="127.0.0.1", port=10255)
controller.start()
(root / "smtp.ready").touch()
Event().wait()
