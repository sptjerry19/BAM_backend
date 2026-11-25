"""Vietnamese voice-over with edge-tts: one mp3 per line.

    tts.py --input lines.json --out DIR --voice vi-VN-HoaiMyNeural

lines.json: [{"id": 0, "text": "..."}]  ->  DIR/voice-0.mp3
The service sometimes returns nothing, so every line is retried.
"""
import argparse
import asyncio
import json
import os
import sys

ATTEMPTS = 4


async def speak(text: str, voice: str, path: str) -> None:
    import edge_tts

    last = "no audio returned"
    for attempt in range(1, ATTEMPTS + 1):
        try:
            await edge_tts.Communicate(text, voice).save(path)
            if os.path.getsize(path) > 0:
                return
        except Exception as error:  # network, service or format trouble: try again
            last = f"{type(error).__name__}: {error}"
        await asyncio.sleep(attempt * 2)
    raise RuntimeError(last)


async def run(lines: list, voice: str, out: str) -> None:
    # one at a time: parallel requests make the service drop answers
    for line in lines:
        await speak(line["text"], voice, os.path.join(out, f"voice-{int(line['id'])}.mp3"))


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True)
    parser.add_argument("--out", required=True)
    parser.add_argument("--voice", required=True)
    args = parser.parse_args()

    with open(args.input, encoding="utf-8") as handle:
        lines = json.load(handle)
    if not lines or any(not str(line.get("text", "")).strip() for line in lines):
        print("there is a line without text", file=sys.stderr)
        return 2

    try:
        asyncio.run(run(lines, args.voice, args.out))
    except Exception as error:
        print(f"voice-over failed: {error}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
