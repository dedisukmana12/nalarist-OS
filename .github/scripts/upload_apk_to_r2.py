#!/usr/bin/env python3
"""
Upload the three release APKs produced by Android Build CI to Cloudflare R2.

Expects env vars:
  R2_ACCOUNT_ID, R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET_NAME
  TENANT_CODE, VERSION_NAME

APKs are stored at:
  builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk

After each successful upload prints:
  APK_URL_{ROLE_UPPER}=builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk
  APK_SHA256_{ROLE_UPPER}=<sha256hex>

Exits with code 1 if any upload or verification fails.
"""

import hashlib
import os
import sys
import pathlib
import time
import boto3
from botocore.config import Config
from botocore.exceptions import ClientError


# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------

def sha256_of_file(path: pathlib.Path) -> str:
    """Return lowercase hex SHA-256 of the file at *path*."""
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def upload_with_retry(s3_client, apk_path: pathlib.Path, bucket: str, key: str, max_attempts: int = 3) -> None:
    """
    Upload *apk_path* to *bucket*/*key* using the provided S3 client.

    After a successful upload, verify the object exists via head_object.
    Retries up to *max_attempts* times with exponential backoff on any failure.

    Raises the last exception if all attempts fail.
    """
    last_exc: Exception = RuntimeError("No attempt made")

    for attempt in range(1, max_attempts + 1):
        try:
            # Upload
            print(f"  Attempt {attempt}/{max_attempts}: uploading {apk_path} -> s3://{bucket}/{key}")
            s3_client.upload_file(
                str(apk_path),
                bucket,
                key,
                ExtraArgs={"ContentType": "application/vnd.android.package-archive"},
            )

            # Verify upload succeeded
            s3_client.head_object(Bucket=bucket, Key=key)
            print(f"  Verified: {key} exists in bucket.")
            return  # success

        except (ClientError, Exception) as exc:  # noqa: BLE001
            last_exc = exc
            print(f"  [WARN] Attempt {attempt} failed: {exc}", file=sys.stderr)
            if attempt < max_attempts:
                sleep_secs = 2 ** (attempt - 1)  # 1s, 2s, 4s …
                print(f"  Retrying in {sleep_secs}s…", file=sys.stderr)
                time.sleep(sleep_secs)

    raise last_exc


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------

def main() -> int:
    account_id   = os.environ["R2_ACCOUNT_ID"]
    access_key   = os.environ["R2_ACCESS_KEY_ID"]
    secret_key   = os.environ["R2_SECRET_ACCESS_KEY"]
    bucket       = os.environ["R2_BUCKET_NAME"]
    tenant_code  = os.environ["TENANT_CODE"]
    version_name = os.environ["VERSION_NAME"]

    endpoint_url = f"https://{account_id}.r2.cloudflarestorage.com"

    s3 = boto3.client(
        "s3",
        endpoint_url=endpoint_url,
        aws_access_key_id=access_key,
        aws_secret_access_key=secret_key,
        config=Config(signature_version="s3v4"),
        region_name="auto",
    )

    apk_map = {
        "siswa":    pathlib.Path("android/app-siswa/build/outputs/apk/release/app-siswa-release.apk"),
        "guru":     pathlib.Path("android/app-guru/build/outputs/apk/release/app-guru-release.apk"),
        "orangtua": pathlib.Path("android/app-orangtua/build/outputs/apk/release/app-orangtua-release.apk"),
    }

    success = True
    for role, apk_path in apk_map.items():
        if not apk_path.exists():
            print(f"[ERROR] APK not found: {apk_path}", file=sys.stderr)
            success = False
            continue

        # Compute SHA-256 checksum before upload
        sha256 = sha256_of_file(apk_path)
        role_upper = role.upper()
        print(f"APK_SHA256_{role_upper}={sha256}")

        # R2 path: builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk
        dest_filename = f"nos-{role}-{tenant_code}-{version_name}.apk"
        key = f"builds/{tenant_code}/{role}/{version_name}/{dest_filename}"
        print(f"Uploading {apk_path} -> s3://{bucket}/{key}")

        try:
            upload_with_retry(s3, apk_path, bucket, key, max_attempts=3)
            print(f"  OK: {key}")
            # Print machine-readable output for CI step capture
            print(f"APK_URL_{role_upper}={key}")
        except Exception as exc:
            print(f"[ERROR] Upload failed for role={role} after retries: {exc}", file=sys.stderr)
            success = False

    if not success:
        print("[ERROR] One or more APK uploads failed.", file=sys.stderr)
        return 1

    return 0


if __name__ == "__main__":
    sys.exit(main())
