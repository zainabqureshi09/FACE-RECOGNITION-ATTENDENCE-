from typing import Optional
from pydantic import BaseModel
from fastapi import Form


class FaceRegisterRequest(BaseModel):
    user_id: int

    @classmethod
    def as_form(
        cls,
        user_id: int = Form(...),
    ):
        return cls(user_id=user_id)


class FaceRegisterResponse(BaseModel):
    success: bool
    message: str
    image_path: Optional[str] = None


class FaceVerifyResponse(BaseModel):
    success: bool
    message: str
    user_id: Optional[int] = None
    confidence: Optional[float] = None


class FaceAttendanceResponse(BaseModel):
    success: bool
    message: str
    user_id: Optional[int] = None
    confidence: Optional[float] = None
    date: Optional[str] = None
    time: Optional[str] = None
