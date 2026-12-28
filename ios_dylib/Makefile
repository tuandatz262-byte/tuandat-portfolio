TARGET := iphone:clang:latest:13.0
ARCHS := arm64

include $(THEOS)/makefiles/common.mk

TWEAK_NAME := NexusKeyAuth

NexusKeyAuth_FILES := NexusKeyAuth.mm
NexusKeyAuth_CFLAGS := -fobjc-arc -O2 -Wall -Wno-unused-parameter -Wno-deprecated-declarations
NexusKeyAuth_FRAMEWORKS := Foundation UIKit Security QuartzCore CoreGraphics

include $(THEOS_MAKE_PATH)/tweak.mk
