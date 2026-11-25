"""Speech-to-text with faster-whisper on the CPU.

    transcribe.py --input audio.wav --out transcript.json --model small --compute-type int8

Exit 2 = the input can never be transcribed (no point retrying).
"""
import argparse
import json
import os
import sys


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True)
    parser.add_argument("--out", required=True)
    parser.add_argument("--model", default="small")
    parser.add_argument("--compute-type", default="int8")
    args = parser.parse_args()

    if not os.path.isfile(args.input) or os.path.getsize(args.input) == 0:
        print("input audio is missing or empty", file=sys.stderr)
        return 2

    from faster_whisper import WhisperModel

    model = WhisperModel(args.model, device="cpu", compute_type=args.compute_type)
    # the VAD filter keeps whisper from inventing sentences over rally noise and music
    segments, info = model.transcribe(args.input, vad_filter=True, condition_on_previous_text=False)

    result = {
        "language": info.language,
        "segments": [
            {
                "start": round(s.start, 3),
                "end": round(s.end, 3),
                "text": s.text.strip(),
                "avg_logprob": round(s.avg_logprob, 4),
                "no_speech_prob": round(s.no_speech_prob, 4),
            }
            for s in segments
            if s.text.strip()
        ],
    }
    with open(args.out, "w", encoding="utf-8") as handle:
        json.dump(result, handle, ensure_ascii=False)
    return 0


if __name__ == "__main__":
    sys.exit(main())
