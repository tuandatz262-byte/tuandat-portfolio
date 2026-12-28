//
//  NexusKeyAuth.mm
//  Transparent Frosted-Glass License Key Gate for iOS (arm64, iOS 13+)
//  Server: https://nexusaivn.site
//
//  Features:
//  - Transparent glass overlay (UIBlurEffectStyleSystemUltraThinMaterialLight)
//  - 1 Key = 1 Device bound silently via iOS Keychain (no HWID shown to user)
//  - Shows exact Server date/time (VN), Expiry date/time, and live ticking duration
//  - Anti-clock-spoof countdown using CACurrentMediaTime()
//  - Draggable transparent floating pill after activation; tap pill to reopen info
//  - Auto-verifies saved key on launch, foreground resume, and every 5 minutes
//

#import <Foundation/Foundation.h>
#import <UIKit/UIKit.h>
#import <Security/Security.h>
#import <QuartzCore/QuartzCore.h>
#include <math.h>

// =============================================================================
// Configuration — edit only if your domain changes
// =============================================================================
static NSString * const kNXVerifyEndpoint   = @"https://nexusaivn.site/verify.php";
static NSString * const kNXGetKeyURL        = @"https://nexusaivn.site/";
static NSString * const kNXKeychainService  = @"site.nexusaivn.keyauth";
static NSString * const kNXAccountDeviceID  = @"device_uid";
static NSString * const kNXAccountSavedKey  = @"saved_license_key";
static const NSTimeInterval kNXRecheckInterval = 300.0; // 5 minutes

// =============================================================================
// Keychain Helpers (silent 1-device binding + saved license key)
// =============================================================================
static NSString *NXKeychainRead(NSString *account) {
    NSDictionary *query = @{
        (__bridge id)kSecClass: (__bridge id)kSecClassGenericPassword,
        (__bridge id)kSecAttrService: kNXKeychainService,
        (__bridge id)kSecAttrAccount: account,
        (__bridge id)kSecReturnData: @YES,
        (__bridge id)kSecMatchLimit: (__bridge id)kSecMatchLimitOne
    };
    CFTypeRef result = NULL;
    OSStatus status = SecItemCopyMatching((__bridge CFDictionaryRef)query, &result);
    if (status == errSecSuccess && result != NULL) {
        NSData *data = (__bridge_transfer NSData *)result;
        return [[NSString alloc] initWithData:data encoding:NSUTF8StringEncoding];
    }
    if (result != NULL) {
        CFRelease(result);
    }
    return nil;
}

static void NXKeychainWrite(NSString *account, NSString *value) {
    if (value.length == 0) return;
    NSData *data = [value dataUsingEncoding:NSUTF8StringEncoding];
    NSDictionary *query = @{
        (__bridge id)kSecClass: (__bridge id)kSecClassGenericPassword,
        (__bridge id)kSecAttrService: kNXKeychainService,
        (__bridge id)kSecAttrAccount: account
    };
    SecItemDelete((__bridge CFDictionaryRef)query);
    NSDictionary *attrs = @{
        (__bridge id)kSecClass: (__bridge id)kSecClassGenericPassword,
        (__bridge id)kSecAttrService: kNXKeychainService,
        (__bridge id)kSecAttrAccount: account,
        (__bridge id)kSecAttrAccessible: (__bridge id)kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly,
        (__bridge id)kSecValueData: data
    };
    SecItemAdd((__bridge CFDictionaryRef)attrs, NULL);
}

static void NXKeychainDelete(NSString *account) {
    NSDictionary *query = @{
        (__bridge id)kSecClass: (__bridge id)kSecClassGenericPassword,
        (__bridge id)kSecAttrService: kNXKeychainService,
        (__bridge id)kSecAttrAccount: account
    };
    SecItemDelete((__bridge CFDictionaryRef)query);
}

static NSString *NXGetOrCreateDeviceID(void) {
    NSString *existing = NXKeychainRead(kNXAccountDeviceID);
    if (existing.length >= 8) {
        return existing;
    }
    NSString *rawId = nil;
    if ([UIDevice currentDevice].identifierForVendor != nil) {
        rawId = [UIDevice currentDevice].identifierForVendor.UUIDString;
    }
    if (rawId.length == 0) {
        rawId = [NSUUID UUID].UUIDString;
    }
    NSString *finalId = [NSString stringWithFormat:@"IOS-%@", rawId];
    NXKeychainWrite(kNXAccountDeviceID, finalId);
    return finalId;
}

static NSString *NXLoadSavedKey(void) {
    return NXKeychainRead(kNXAccountSavedKey);
}

static void NXSaveKey(NSString *keyCode) {
    NXKeychainWrite(kNXAccountSavedKey, keyCode);
}

static void NXClearSavedKey(void) {
    NXKeychainDelete(kNXAccountSavedKey);
}

// =============================================================================
// Formatting Helpers (Vietnamese time + compact pill countdown)
// =============================================================================
static NSString *NXFormatVNDateTime(NSTimeInterval unixSec) {
    if (unixSec <= 0) return @"Vĩnh viễn";
    NSDate *date = [NSDate dateWithTimeIntervalSince1970:unixSec];
    NSDateFormatter *fmt = [[NSDateFormatter alloc] init];
    fmt.locale = [NSLocale localeWithLocaleIdentifier:@"en_US_POSIX"];
    fmt.timeZone = [NSTimeZone timeZoneForSecondsFromGMT:7 * 3600];
    fmt.dateFormat = @"dd/MM/yyyy HH:mm:ss";
    return [fmt stringFromDate:date];
}

static NSString *NXFormatLongRemaining(NSInteger seconds, BOOL isLifetime) {
    if (isLifetime || seconds < 0) return @"Vĩnh viễn";
    if (seconds <= 0) return @"Đã hết hạn";
    NSInteger d = seconds / 86400;
    NSInteger h = (seconds % 86400) / 3600;
    NSInteger m = (seconds % 3600) / 60;
    NSInteger s = seconds % 60;
    if (d > 0) {
        return [NSString stringWithFormat:@"%ld ngày %02ld giờ %02ld phút %02ld giây", (long)d, (long)h, (long)m, (long)s];
    }
    if (h > 0) {
        return [NSString stringWithFormat:@"%02ld giờ %02ld phút %02ld giây", (long)h, (long)m, (long)s];
    }
    if (m > 0) {
        return [NSString stringWithFormat:@"%02ld phút %02ld giây", (long)m, (long)s];
    }
    return [NSString stringWithFormat:@"%ld giây", (long)s];
}

static NSString *NXFormatCompactRemaining(NSInteger seconds, BOOL isLifetime) {
    if (isLifetime || seconds < 0) return @"Vĩnh viễn";
    if (seconds <= 0) return @"Hết hạn";
    NSInteger d = seconds / 86400;
    NSInteger h = (seconds % 86400) / 3600;
    NSInteger m = (seconds % 3600) / 60;
    NSInteger s = seconds % 60;
    if (d > 0) {
        return [NSString stringWithFormat:@"%ldn %02ld:%02ld:%02ld", (long)d, (long)h, (long)m, (long)s];
    }
    return [NSString stringWithFormat:@"%02ld:%02ld:%02ld", (long)h, (long)m, (long)s];
}

static UIColor *NXAccentBlue(void) {
    return [UIColor colorWithRed:0.0/255.0 green:103.0/255.0 blue:192.0/255.0 alpha:1.0];
}

static UIColor *NXSuccessGreen(void) {
    return [UIColor colorWithRed:15.0/255.0 green:123.0/255.0 blue:15.0/255.0 alpha:1.0];
}

static UIColor *NXDangerRed(void) {
    return [UIColor colorWithRed:196.0/255.0 green:43.0/255.0 blue:28.0/255.0 alpha:1.0];
}

// =============================================================================
// Transparent Passthrough Window
// =============================================================================
@interface NXKeyPassthroughWindow : UIWindow
@property (nonatomic, assign) BOOL allowPassthrough;
@end

@implementation NXKeyPassthroughWindow
- (UIView *)hitTest:(CGPoint)point withEvent:(UIEvent *)event {
    UIView *hitView = [super hitTest:point withEvent:event];
    if (self.allowPassthrough) {
        if (hitView == self || hitView == self.rootViewController.view) {
            return nil;
        }
    }
    return hitView;
}
@end

// =============================================================================
// Main Glass UI View Controller
// =============================================================================
@interface NXKeyRootViewController : UIViewController <UITextFieldDelegate>
@property (nonatomic, weak) NXKeyPassthroughWindow *hostWindow;

// Shared two-layer frosted glass card
@property (nonatomic, strong) UIVisualEffectView *backdropBlurView;
@property (nonatomic, strong) UIView *cardShadowContainer;
@property (nonatomic, strong) UIVisualEffectView *cardBlurView;
@property (nonatomic, strong) UIStackView *containerStack;
@property (nonatomic, strong) NSLayoutConstraint *cardCenterYConstraint;

// State A: Key Entry
@property (nonatomic, strong) UIStackView *entryStack;
@property (nonatomic, strong) UITextField *keyTextField;
@property (nonatomic, strong) UIButton *activateButton;
@property (nonatomic, strong) UIActivityIndicatorView *spinner;
@property (nonatomic, strong) UILabel *statusLabel;

// State B: Active License Info
@property (nonatomic, strong) UIStackView *infoStack;
@property (nonatomic, strong) UILabel *infoKeyLabel;
@property (nonatomic, strong) UILabel *infoTypeBadge;
@property (nonatomic, strong) UILabel *infoServerTimeValue;
@property (nonatomic, strong) UILabel *infoExpireValue;
@property (nonatomic, strong) UILabel *infoRemainingValue;
@property (nonatomic, strong) UILabel *infoDeviceValue;

// Floating transparent pill
@property (nonatomic, strong) UIVisualEffectView *floatingPill;
@property (nonatomic, strong) UILabel *pillLabel;
@property (nonatomic, assign) BOOL pillPositioned;

// License & anti-spoof timing state
@property (nonatomic, copy) NSString *activeKeyCode;
@property (nonatomic, copy) NSString *activeKeyType;
@property (nonatomic, copy) NSString *activeExpiresVN;
@property (nonatomic, copy) NSString *fallbackServerTimeVN;
@property (nonatomic, assign) BOOL isLifetime;
@property (nonatomic, assign) BOOL isLicenseActive;
@property (nonatomic, assign) NSTimeInterval baseRemainingSeconds;
@property (nonatomic, assign) NSTimeInterval baseServerUnix;
@property (nonatomic, assign) CFTimeInterval anchorMonotonicTime;
@property (nonatomic, assign) BOOL isVerifying;
@property (nonatomic, assign) BOOL isReverifyTriggered;
@property (nonatomic, strong) NSTimer *tickTimer;
@property (nonatomic, strong) NSTimer *recheckTimer;
@end

@implementation NXKeyRootViewController

- (BOOL)shouldAutorotate {
    return YES;
}

- (UIInterfaceOrientationMask)supportedInterfaceOrientations {
    return UIInterfaceOrientationMaskAll;
}

- (void)viewDidLoad {
    [super viewDidLoad];
    self.view.backgroundColor = [UIColor clearColor];

    [self setupBackdropAndCard];
    [self setupEntryUI];
    [self setupActiveInfoUI];
    [self setupFloatingPill];

    [[NSNotificationCenter defaultCenter] addObserver:self selector:@selector(onKeyboardWillShow:) name:UIKeyboardWillShowNotification object:nil];
    [[NSNotificationCenter defaultCenter] addObserver:self selector:@selector(onKeyboardWillHide:) name:UIKeyboardWillHideNotification object:nil];
    [[NSNotificationCenter defaultCenter] addObserver:self selector:@selector(onAppDidBecomeActive) name:UIApplicationDidBecomeActiveNotification object:nil];

    // Start timers
    self.tickTimer = [NSTimer scheduledTimerWithTimeInterval:1.0 target:self selector:@selector(onTick) userInfo:nil repeats:YES];
    self.recheckTimer = [NSTimer scheduledTimerWithTimeInterval:kNXRecheckInterval target:self selector:@selector(onPeriodicRecheck) userInfo:nil repeats:YES];

    NSString *savedKey = NXLoadSavedKey();
    if (savedKey.length > 0) {
        self.keyTextField.text = savedKey;
        [self showCardWithEntryState:YES];
        [self setStatusMessage:@"Đang kiểm tra Key đã lưu..." color:[UIColor colorWithWhite:0.25 alpha:1.0]];
        [self verifyKeyCode:savedKey silentAutoLaunch:YES];
    } else {
        [self showCardWithEntryState:YES];
    }
}

- (void)dealloc {
    [self.tickTimer invalidate];
    [self.recheckTimer invalidate];
    [[NSNotificationCenter defaultCenter] removeObserver:self];
}

- (void)viewDidLayoutSubviews {
    [super viewDidLayoutSubviews];
    if (!self.pillPositioned && self.view.bounds.size.width > 0) {
        UIEdgeInsets insets = self.view.safeAreaInsets;
        CGRect frame = self.floatingPill.frame;
        if (frame.size.width < 10) frame.size = CGSizeMake(144, 34);
        frame.origin = CGPointMake(self.view.bounds.size.width - insets.right - frame.size.width - 14,
                                   MAX(insets.top + 10, 20));
        self.floatingPill.frame = frame;
        self.pillPositioned = YES;
    }
}

#pragma mark - UI Construction

- (void)setupBackdropAndCard {
    // Layer 1: Full-screen soft frosted glass backdrop (live blur)
    UIBlurEffect *backdropBlur = [UIBlurEffect effectWithStyle:UIBlurEffectStyleSystemUltraThinMaterialLight];
    self.backdropBlurView = [[UIVisualEffectView alloc] initWithEffect:backdropBlur];
    self.backdropBlurView.frame = self.view.bounds;
    self.backdropBlurView.autoresizingMask = UIViewAutoresizingFlexibleWidth | UIViewAutoresizingFlexibleHeight;
    self.backdropBlurView.backgroundColor = [UIColor clearColor];
    self.backdropBlurView.contentView.backgroundColor = [UIColor colorWithWhite:0.0 alpha:0.12];
    [self.view addSubview:self.backdropBlurView];

    // Floating shadow wrapper so the blur card keeps rounded clipping + soft drop shadow
    self.cardShadowContainer = [[UIView alloc] init];
    self.cardShadowContainer.translatesAutoresizingMaskIntoConstraints = NO;
    self.cardShadowContainer.backgroundColor = [UIColor clearColor];
    self.cardShadowContainer.layer.shadowColor = [UIColor blackColor].CGColor;
    self.cardShadowContainer.layer.shadowOpacity = 0.20;
    self.cardShadowContainer.layer.shadowRadius = 26.0;
    self.cardShadowContainer.layer.shadowOffset = CGSizeMake(0, 12);
    [self.view addSubview:self.cardShadowContainer];

    // Layer 2: Center denser frosted glass card
    UIBlurEffect *cardBlur = [UIBlurEffect effectWithStyle:UIBlurEffectStyleSystemThickMaterialLight];
    self.cardBlurView = [[UIVisualEffectView alloc] initWithEffect:cardBlur];
    self.cardBlurView.translatesAutoresizingMaskIntoConstraints = NO;
    self.cardBlurView.backgroundColor = [UIColor clearColor];
    self.cardBlurView.contentView.backgroundColor = [UIColor colorWithWhite:1.0 alpha:0.20];
    self.cardBlurView.layer.cornerRadius = 24.0;
    self.cardBlurView.layer.masksToBounds = YES;
    self.cardBlurView.layer.borderWidth = 1.2;
    self.cardBlurView.layer.borderColor = [UIColor colorWithWhite:1.0 alpha:0.82].CGColor;
    [self.cardShadowContainer addSubview:self.cardBlurView];

    // Outer vertical stack automatically collapses hidden entryStack / infoStack (no extra blank space!)
    self.containerStack = [[UIStackView alloc] init];
    self.containerStack.translatesAutoresizingMaskIntoConstraints = NO;
    self.containerStack.axis = UILayoutConstraintAxisVertical;
    [self.cardBlurView.contentView addSubview:self.containerStack];

    self.cardCenterYConstraint = [self.cardShadowContainer.centerYAnchor constraintEqualToAnchor:self.view.centerYAnchor constant:0];
    NSLayoutConstraint *maxWidth = [self.cardShadowContainer.widthAnchor constraintLessThanOrEqualToConstant:344.0];
    NSLayoutConstraint *prefWidth = [self.cardShadowContainer.widthAnchor constraintEqualToAnchor:self.view.widthAnchor constant:-36.0];
    prefWidth.priority = UILayoutPriorityDefaultHigh;

    [NSLayoutConstraint activateConstraints:@[
        [self.cardShadowContainer.centerXAnchor constraintEqualToAnchor:self.view.centerXAnchor],
        self.cardCenterYConstraint,
        maxWidth,
        prefWidth,

        [self.cardBlurView.topAnchor constraintEqualToAnchor:self.cardShadowContainer.topAnchor],
        [self.cardBlurView.leadingAnchor constraintEqualToAnchor:self.cardShadowContainer.leadingAnchor],
        [self.cardBlurView.trailingAnchor constraintEqualToAnchor:self.cardShadowContainer.trailingAnchor],
        [self.cardBlurView.bottomAnchor constraintEqualToAnchor:self.cardShadowContainer.bottomAnchor],

        [self.containerStack.topAnchor constraintEqualToAnchor:self.cardBlurView.contentView.topAnchor constant:22],
        [self.containerStack.leadingAnchor constraintEqualToAnchor:self.cardBlurView.contentView.leadingAnchor constant:20],
        [self.containerStack.trailingAnchor constraintEqualToAnchor:self.cardBlurView.contentView.trailingAnchor constant:-20],
        [self.containerStack.bottomAnchor constraintEqualToAnchor:self.cardBlurView.contentView.bottomAnchor constant:-20]
    ]];
}

- (UIView *)buildInfoRowWithTitle:(NSString *)title valueLabelOut:(UILabel * __strong *)outLabel {
    UIView *row = [[UIView alloc] init];
    row.translatesAutoresizingMaskIntoConstraints = NO;
    row.backgroundColor = [UIColor colorWithWhite:1.0 alpha:0.52];
    row.layer.cornerRadius = 12.0;
    row.layer.borderWidth = 0.8;
    row.layer.borderColor = [UIColor colorWithWhite:1.0 alpha:0.75].CGColor;

    UILabel *kLabel = [[UILabel alloc] init];
    kLabel.translatesAutoresizingMaskIntoConstraints = NO;
    kLabel.text = title;
    kLabel.font = [UIFont systemFontOfSize:11.5 weight:UIFontWeightSemibold];
    kLabel.textColor = [UIColor colorWithRed:0.32 green:0.36 blue:0.43 alpha:1.0];

    UILabel *vLabel = [[UILabel alloc] init];
    vLabel.translatesAutoresizingMaskIntoConstraints = NO;
    vLabel.text = @"--";
    vLabel.font = [UIFont monospacedDigitSystemFontOfSize:13.5 weight:UIFontWeightBold];
    vLabel.textColor = [UIColor colorWithRed:0.10 green:0.11 blue:0.13 alpha:1.0];
    vLabel.adjustsFontSizeToFitWidth = YES;
    vLabel.minimumScaleFactor = 0.78;

    [row addSubview:kLabel];
    [row addSubview:vLabel];
    [NSLayoutConstraint activateConstraints:@[
        [kLabel.topAnchor constraintEqualToAnchor:row.topAnchor constant:8],
        [kLabel.leadingAnchor constraintEqualToAnchor:row.leadingAnchor constant:12],
        [kLabel.trailingAnchor constraintEqualToAnchor:row.trailingAnchor constant:-12],
        [vLabel.topAnchor constraintEqualToAnchor:kLabel.bottomAnchor constant:2],
        [vLabel.leadingAnchor constraintEqualToAnchor:row.leadingAnchor constant:12],
        [vLabel.trailingAnchor constraintEqualToAnchor:row.trailingAnchor constant:-12],
        [vLabel.bottomAnchor constraintEqualToAnchor:row.bottomAnchor constant:-8]
    ]];

    if (outLabel) *outLabel = vLabel;
    return row;
}

- (UIButton *)styledButtonWithTitle:(NSString *)title bg:(UIColor *)bg fg:(UIColor *)fg border:(UIColor *)border {
    UIButton *btn = [UIButton buttonWithType:UIButtonTypeSystem];
    btn.translatesAutoresizingMaskIntoConstraints = NO;
    [btn setTitle:title forState:UIControlStateNormal];
    [btn setTitleColor:fg forState:UIControlStateNormal];
    btn.titleLabel.font = [UIFont systemFontOfSize:14.5 weight:UIFontWeightSemibold];
    btn.backgroundColor = bg;
    btn.layer.cornerRadius = 13.0;
    if (border) {
        btn.layer.borderWidth = 1.0;
        btn.layer.borderColor = border.CGColor;
    }
    [btn.heightAnchor constraintEqualToConstant:44.0].active = YES;
    return btn;
}

- (void)setupEntryUI {
    self.entryStack = [[UIStackView alloc] init];
    self.entryStack.translatesAutoresizingMaskIntoConstraints = NO;
    self.entryStack.axis = UILayoutConstraintAxisVertical;
    self.entryStack.spacing = 11.0;
    [self.containerStack addArrangedSubview:self.entryStack];

    UILabel *titleLbl = [[UILabel alloc] init];
    titleLbl.text = @"NEXUS KEY";
    titleLbl.font = [UIFont systemFontOfSize:22 weight:UIFontWeightBold];
    titleLbl.textAlignment = NSTextAlignmentCenter;
    titleLbl.textColor = [UIColor colorWithRed:0.09 green:0.11 blue:0.14 alpha:1.0];

    UILabel *subLbl = [[UILabel alloc] init];
    subLbl.text = @"1 Key · Tự động lưu 1 thiết bị";
    subLbl.font = [UIFont systemFontOfSize:12.5 weight:UIFontWeightMedium];
    subLbl.textAlignment = NSTextAlignmentCenter;
    subLbl.textColor = [UIColor colorWithRed:0.31 green:0.35 blue:0.42 alpha:1.0];

    self.keyTextField = [[UITextField alloc] init];
    self.keyTextField.translatesAutoresizingMaskIntoConstraints = NO;
    self.keyTextField.delegate = self;
    self.keyTextField.attributedPlaceholder = [[NSAttributedString alloc]
        initWithString:@"Nhập mã Key tại đây..."
            attributes:@{
                NSForegroundColorAttributeName: [UIColor colorWithRed:0.35 green:0.39 blue:0.47 alpha:0.88],
                NSFontAttributeName: [UIFont systemFontOfSize:14.0 weight:UIFontWeightMedium]
            }];
    self.keyTextField.textAlignment = NSTextAlignmentCenter;
    self.keyTextField.autocapitalizationType = UITextAutocapitalizationTypeAllCharacters;
    self.keyTextField.autocorrectionType = UITextAutocorrectionTypeNo;
    self.keyTextField.returnKeyType = UIReturnKeyDone;
    self.keyTextField.clearButtonMode = UITextFieldViewModeWhileEditing;
    self.keyTextField.leftView = [[UIView alloc] initWithFrame:CGRectMake(0, 0, 12, 1)];
    self.keyTextField.leftViewMode = UITextFieldViewModeAlways;
    self.keyTextField.rightView = [[UIView alloc] initWithFrame:CGRectMake(0, 0, 12, 1)];
    self.keyTextField.rightViewMode = UITextFieldViewModeUnlessEditing;
    self.keyTextField.font = [UIFont monospacedSystemFontOfSize:15.0 weight:UIFontWeightSemibold];
    self.keyTextField.textColor = [UIColor colorWithRed:0.09 green:0.11 blue:0.14 alpha:1.0];
    self.keyTextField.backgroundColor = [UIColor colorWithWhite:1.0 alpha:0.78];
    self.keyTextField.layer.cornerRadius = 14.0;
    self.keyTextField.layer.borderWidth = 1.0;
    self.keyTextField.layer.borderColor = [UIColor colorWithRed:0.0 green:0.40 blue:0.75 alpha:0.32].CGColor;
    [self.keyTextField.heightAnchor constraintEqualToConstant:46.0].active = YES;

    self.activateButton = [self styledButtonWithTitle:@"Kích hoạt Key"
                                                   bg:NXAccentBlue()
                                                   fg:[UIColor whiteColor]
                                               border:nil];
    [self.activateButton addTarget:self action:@selector(onTapActivate) forControlEvents:UIControlEventTouchUpInside];

    self.spinner = [[UIActivityIndicatorView alloc] initWithActivityIndicatorStyle:UIActivityIndicatorViewStyleMedium];
    self.spinner.color = [UIColor whiteColor];
    self.spinner.translatesAutoresizingMaskIntoConstraints = NO;
    self.spinner.hidesWhenStopped = YES;
    [self.activateButton addSubview:self.spinner];
    [NSLayoutConstraint activateConstraints:@[
        [self.spinner.trailingAnchor constraintEqualToAnchor:self.activateButton.trailingAnchor constant:-14],
        [self.spinner.centerYAnchor constraintEqualToAnchor:self.activateButton.centerYAnchor]
    ]];

    UIButton *pasteButton = [self styledButtonWithTitle:@"Dán"
                                                     bg:[UIColor colorWithWhite:1.0 alpha:0.62]
                                                     fg:[UIColor colorWithRed:0.12 green:0.14 blue:0.18 alpha:1.0]
                                                 border:[UIColor colorWithWhite:1.0 alpha:0.8]];
    [pasteButton addTarget:self action:@selector(onTapPaste) forControlEvents:UIControlEventTouchUpInside];
    [pasteButton.widthAnchor constraintEqualToConstant:78.0].active = YES;

    UIStackView *actionRow = [[UIStackView alloc] initWithArrangedSubviews:@[self.activateButton, pasteButton]];
    actionRow.axis = UILayoutConstraintAxisHorizontal;
    actionRow.spacing = 8.0;

    UIButton *getKeyBtn = [self styledButtonWithTitle:@"Lấy Key Free 24h (Get Key)"
                                                   bg:[UIColor colorWithRed:0.0 green:0.40 blue:0.75 alpha:0.13]
                                                   fg:NXAccentBlue()
                                               border:[UIColor colorWithRed:0.0 green:0.40 blue:0.75 alpha:0.35]];
    [getKeyBtn addTarget:self action:@selector(onTapGetKey) forControlEvents:UIControlEventTouchUpInside];

    self.statusLabel = [[UILabel alloc] init];
    self.statusLabel.font = [UIFont systemFontOfSize:12.0 weight:UIFontWeightMedium];
    self.statusLabel.textAlignment = NSTextAlignmentCenter;
    self.statusLabel.numberOfLines = 3;
    self.statusLabel.textColor = [UIColor colorWithRed:0.31 green:0.35 blue:0.42 alpha:1.0];
    self.statusLabel.text = @"Nhập Key để kích hoạt & xem thời hạn sử dụng";

    [self.entryStack addArrangedSubview:titleLbl];
    [self.entryStack addArrangedSubview:subLbl];
    [self.entryStack setCustomSpacing:14.0 afterView:subLbl];
    [self.entryStack addArrangedSubview:self.keyTextField];
    [self.entryStack addArrangedSubview:actionRow];
    [self.entryStack addArrangedSubview:getKeyBtn];
    [self.entryStack addArrangedSubview:self.statusLabel];
}

- (void)setupActiveInfoUI {
    self.infoStack = [[UIStackView alloc] init];
    self.infoStack.translatesAutoresizingMaskIntoConstraints = NO;
    self.infoStack.axis = UILayoutConstraintAxisVertical;
    self.infoStack.spacing = 9.0;
    self.infoStack.hidden = YES;
    [self.containerStack addArrangedSubview:self.infoStack];

    UILabel *okTitle = [[UILabel alloc] init];
    okTitle.text = @"Kích hoạt thành công";
    okTitle.font = [UIFont systemFontOfSize:19 weight:UIFontWeightBold];
    okTitle.textAlignment = NSTextAlignmentCenter;
    okTitle.textColor = NXSuccessGreen();

    self.infoKeyLabel = [[UILabel alloc] init];
    self.infoKeyLabel.font = [UIFont monospacedSystemFontOfSize:14.5 weight:UIFontWeightBold];
    self.infoKeyLabel.textAlignment = NSTextAlignmentCenter;
    self.infoKeyLabel.textColor = [UIColor colorWithRed:0.09 green:0.11 blue:0.14 alpha:1.0];

    self.infoTypeBadge = [[UILabel alloc] init];
    self.infoTypeBadge.font = [UIFont systemFontOfSize:11.5 weight:UIFontWeightSemibold];
    self.infoTypeBadge.textAlignment = NSTextAlignmentCenter;
    self.infoTypeBadge.textColor = NXAccentBlue();

    UILabel *serverLbl = nil;
    UILabel *expireLbl = nil;
    UILabel *remLbl = nil;
    UILabel *devLbl = nil;

    UIView *rowServer = [self buildInfoRowWithTitle:@"NGÀY GIỜ HIỆN TẠI (VN)" valueLabelOut:&serverLbl];
    UIView *rowExpire = [self buildInfoRowWithTitle:@"NGÀY GIỜ HẾT HẠN" valueLabelOut:&expireLbl];
    UIView *rowRem    = [self buildInfoRowWithTitle:@"THỜI GIAN SỬ DỤNG CÒN LẠI" valueLabelOut:&remLbl];
    UIView *rowDev    = [self buildInfoRowWithTitle:@"THIẾT BỊ ĐÃ LƯU" valueLabelOut:&devLbl];

    self.infoServerTimeValue = serverLbl;
    self.infoExpireValue = expireLbl;
    self.infoRemainingValue = remLbl;
    self.infoRemainingValue.textColor = NXAccentBlue();
    self.infoDeviceValue = devLbl;
    self.infoDeviceValue.text = @"Đã khoá cố định 1/1 thiết bị";

    UIButton *enterAppBtn = [self styledButtonWithTitle:@"Vào ứng dụng"
                                                     bg:NXAccentBlue()
                                                     fg:[UIColor whiteColor]
                                                 border:nil];
    [enterAppBtn addTarget:self action:@selector(onTapEnterApp) forControlEvents:UIControlEventTouchUpInside];

    UIButton *hidePillBtn = [self styledButtonWithTitle:@"Ẩn thanh nổi"
                                                     bg:[UIColor colorWithWhite:1.0 alpha:0.62]
                                                     fg:[UIColor colorWithRed:0.16 green:0.19 blue:0.24 alpha:1.0]
                                                 border:[UIColor colorWithWhite:1.0 alpha:0.8]];
    [hidePillBtn addTarget:self action:@selector(onTapHidePill) forControlEvents:UIControlEventTouchUpInside];

    UIButton *changeKeyBtn = [self styledButtonWithTitle:@"Đổi Key"
                                                      bg:[UIColor colorWithRed:0.77 green:0.17 blue:0.11 alpha:0.10]
                                                      fg:NXDangerRed()
                                                  border:[UIColor colorWithRed:0.77 green:0.17 blue:0.11 alpha:0.25]];
    [changeKeyBtn addTarget:self action:@selector(onTapChangeKey) forControlEvents:UIControlEventTouchUpInside];

    UIStackView *secondaryRow = [[UIStackView alloc] initWithArrangedSubviews:@[hidePillBtn, changeKeyBtn]];
    secondaryRow.axis = UILayoutConstraintAxisHorizontal;
    secondaryRow.spacing = 8.0;
    secondaryRow.distribution = UIStackViewDistributionFillEqually;

    [self.infoStack addArrangedSubview:okTitle];
    [self.infoStack addArrangedSubview:self.infoKeyLabel];
    [self.infoStack addArrangedSubview:self.infoTypeBadge];
    [self.infoStack addArrangedSubview:rowServer];
    [self.infoStack addArrangedSubview:rowExpire];
    [self.infoStack addArrangedSubview:rowRem];
    [self.infoStack addArrangedSubview:rowDev];
    [self.infoStack setCustomSpacing:12.0 afterView:rowDev];
    [self.infoStack addArrangedSubview:enterAppBtn];
    [self.infoStack addArrangedSubview:secondaryRow];
}

- (void)setupFloatingPill {
    UIBlurEffect *blur = [UIBlurEffect effectWithStyle:UIBlurEffectStyleSystemMaterialLight];
    self.floatingPill = [[UIVisualEffectView alloc] initWithEffect:blur];
    self.floatingPill.frame = CGRectMake(20, 44, 148, 34);
    self.floatingPill.backgroundColor = [UIColor clearColor];
    self.floatingPill.contentView.backgroundColor = [UIColor colorWithWhite:1.0 alpha:0.18];
    self.floatingPill.layer.cornerRadius = 17.0;
    self.floatingPill.layer.masksToBounds = YES;
    self.floatingPill.layer.borderWidth = 1.0;
    self.floatingPill.layer.borderColor = [UIColor colorWithWhite:1.0 alpha:0.76].CGColor;
    self.floatingPill.hidden = YES;

    UIView *dot = [[UIView alloc] initWithFrame:CGRectMake(12, 13, 8, 8)];
    dot.backgroundColor = NXSuccessGreen();
    dot.layer.cornerRadius = 4.0;
    [self.floatingPill.contentView addSubview:dot];

    self.pillLabel = [[UILabel alloc] initWithFrame:CGRectMake(26, 0, 114, 34)];
    self.pillLabel.font = [UIFont monospacedDigitSystemFontOfSize:12.5 weight:UIFontWeightBold];
    self.pillLabel.textColor = [UIColor colorWithRed:0.09 green:0.11 blue:0.14 alpha:1.0];
    self.pillLabel.textAlignment = NSTextAlignmentCenter;
    self.pillLabel.text = @"--:--:--";
    [self.floatingPill.contentView addSubview:self.pillLabel];

    UIPanGestureRecognizer *pan = [[UIPanGestureRecognizer alloc] initWithTarget:self action:@selector(onPanPill:)];
    [self.floatingPill addGestureRecognizer:pan];

    UITapGestureRecognizer *tap = [[UITapGestureRecognizer alloc] initWithTarget:self action:@selector(onTapPill)];
    [self.floatingPill addGestureRecognizer:tap];

    [self.view addSubview:self.floatingPill];
}

#pragma mark - Transitions & Animations

- (void)showCardWithEntryState:(BOOL)isEntry {
    self.hostWindow.allowPassthrough = NO;
    self.backdropBlurView.hidden = NO;
    self.cardShadowContainer.hidden = NO;
    self.floatingPill.hidden = YES;
    self.entryStack.hidden = !isEntry;
    self.infoStack.hidden = isEntry;
    [self.view layoutIfNeeded];

    self.backdropBlurView.alpha = 0.0;
    self.cardShadowContainer.alpha = 0.0;
    self.cardShadowContainer.transform = CGAffineTransformMakeScale(0.95, 0.95);
    [UIView animateWithDuration:0.24 delay:0 options:UIViewAnimationOptionCurveEaseOut animations:^{
        self.backdropBlurView.alpha = 1.0;
        self.cardShadowContainer.alpha = 1.0;
        self.cardShadowContainer.transform = CGAffineTransformIdentity;
    } completion:nil];
}

- (void)collapseToFloatingPill:(BOOL)showPill {
    [self.view endEditing:YES];
    self.hostWindow.allowPassthrough = YES;
    [UIView animateWithDuration:0.20 animations:^{
        self.backdropBlurView.alpha = 0.0;
        self.cardShadowContainer.alpha = 0.0;
        self.cardShadowContainer.transform = CGAffineTransformMakeScale(0.96, 0.96);
    } completion:^(BOOL finished) {
        self.backdropBlurView.hidden = YES;
        self.cardShadowContainer.hidden = YES;
        self.floatingPill.hidden = !showPill;
    }];
}

- (void)shakeCard {
    CAKeyframeAnimation *anim = [CAKeyframeAnimation animationWithKeyPath:@"transform.translation.x"];
    anim.timingFunction = [CAMediaTimingFunction functionWithName:kCAMediaTimingFunctionEaseOut];
    anim.duration = 0.42;
    anim.values = @[@(-10), @(10), @(-7), @(7), @(-3), @(3), @(0)];
    [self.cardShadowContainer.layer addAnimation:anim forKey:@"nxShake"];
}

- (void)setStatusMessage:(NSString *)msg color:(UIColor *)color {
    self.statusLabel.text = msg ?: @"";
    self.statusLabel.textColor = color;
}

#pragma mark - Actions

- (BOOL)textFieldShouldReturn:(UITextField *)textField {
    [textField resignFirstResponder];
    [self onTapActivate];
    return YES;
}

- (void)onTapPaste {
    NSString *clip = [UIPasteboard generalPasteboard].string;
    if (clip.length > 0) {
        self.keyTextField.text = [clip stringByTrimmingCharactersInSet:[NSCharacterSet whitespaceAndNewlineCharacterSet]];
        [self setStatusMessage:@"Đã dán Key từ bộ nhớ tạm." color:NXAccentBlue()];
    } else {
        [self setStatusMessage:@"Bộ nhớ tạm đang trống." color:NXDangerRed()];
    }
}

- (void)onTapGetKey {
    NSURL *url = [NSURL URLWithString:kNXGetKeyURL];
    if (url) {
        [[UIApplication sharedApplication] openURL:url options:@{} completionHandler:nil];
    }
}

- (void)onTapActivate {
    [self.view endEditing:YES];
    NSString *code = [self.keyTextField.text stringByTrimmingCharactersInSet:[NSCharacterSet whitespaceAndNewlineCharacterSet]];
    if (code.length == 0) {
        [self setStatusMessage:@"Vui lòng nhập mã Key trước khi kích hoạt." color:NXDangerRed()];
        [self shakeCard];
        return;
    }
    [self verifyKeyCode:code silentAutoLaunch:NO];
}

- (void)onTapEnterApp {
    [self collapseToFloatingPill:YES];
}

- (void)onTapHidePill {
    [self collapseToFloatingPill:NO];
}

- (void)onTapChangeKey {
    NXClearSavedKey();
    self.isLicenseActive = NO;
    self.activeKeyCode = nil;
    self.keyTextField.text = @"";
    [self setStatusMessage:@"Đã xoá Key cũ. Nhập Key mới để kích hoạt." color:[UIColor colorWithRed:0.31 green:0.35 blue:0.42 alpha:1.0]];
    [self showCardWithEntryState:YES];
}

- (void)onTapPill {
    if (self.isLicenseActive) {
        [self refreshInfoLabels];
        [self showCardWithEntryState:NO];
    } else {
        [self showCardWithEntryState:YES];
    }
}

- (void)onPanPill:(UIPanGestureRecognizer *)pan {
    CGPoint delta = [pan translationInView:self.view];
    CGRect f = self.floatingPill.frame;
    f.origin.x += delta.x;
    f.origin.y += delta.y;

    UIEdgeInsets insets = self.view.safeAreaInsets;
    CGFloat minX = insets.left + 6;
    CGFloat maxX = self.view.bounds.size.width - insets.right - f.size.width - 6;
    CGFloat minY = insets.top + 6;
    CGFloat maxY = self.view.bounds.size.height - insets.bottom - f.size.height - 6;
    f.origin.x = MAX(minX, MIN(maxX, f.origin.x));
    f.origin.y = MAX(minY, MIN(maxY, f.origin.y));

    self.floatingPill.frame = f;
    [pan setTranslation:CGPointZero inView:self.view];
}

#pragma mark - Keyboard Adjustments

- (void)onKeyboardWillShow:(NSNotification *)note {
    CGRect kbRect = [note.userInfo[UIKeyboardFrameEndUserInfoKey] CGRectValue];
    NSTimeInterval dur = [note.userInfo[UIKeyboardAnimationDurationUserInfoKey] doubleValue];
    self.cardCenterYConstraint.constant = -MIN(kbRect.size.height * 0.42, 110.0);
    [UIView animateWithDuration:dur animations:^{
        [self.view layoutIfNeeded];
    }];
}

- (void)onKeyboardWillHide:(NSNotification *)note {
    NSTimeInterval dur = [note.userInfo[UIKeyboardAnimationDurationUserInfoKey] doubleValue];
    self.cardCenterYConstraint.constant = 0;
    [UIView animateWithDuration:dur animations:^{
        [self.view layoutIfNeeded];
    }];
}

#pragma mark - Timers & Anti-Clock-Spoof Countdown

- (void)onTick {
    if (!self.isLicenseActive) return;
    [self refreshInfoLabels];
}

- (void)refreshInfoLabels {
    CFTimeInterval elapsed = MAX(0.0, CACurrentMediaTime() - self.anchorMonotonicTime);
    if (self.baseServerUnix > 0) {
        self.infoServerTimeValue.text = NXFormatVNDateTime(self.baseServerUnix + elapsed);
    } else if (self.fallbackServerTimeVN.length > 0) {
        self.infoServerTimeValue.text = self.fallbackServerTimeVN;
    }

    self.infoExpireValue.text = self.activeExpiresVN.length > 0 ? self.activeExpiresVN : @"Vĩnh viễn";

    if (self.isLifetime) {
        self.infoRemainingValue.text = @"Vĩnh viễn";
        self.pillLabel.text = @"Vĩnh viễn";
    } else {
        NSInteger left = MAX((NSInteger)0, (NSInteger)llround(self.baseRemainingSeconds - elapsed));
        self.infoRemainingValue.text = NXFormatLongRemaining(left, NO);
        self.pillLabel.text = NXFormatCompactRemaining(left, NO);

        if (left == 0 && !self.isReverifyTriggered && self.activeKeyCode.length > 0) {
            self.isReverifyTriggered = YES;
            [self verifyKeyCode:self.activeKeyCode silentAutoLaunch:NO];
        }
    }
}

- (void)onPeriodicRecheck {
    if (self.isLicenseActive && self.activeKeyCode.length > 0 && !self.isVerifying) {
        [self verifyKeyCode:self.activeKeyCode silentAutoLaunch:YES];
    }
}

- (void)onAppDidBecomeActive {
    if (self.isLicenseActive && self.activeKeyCode.length > 0 && !self.isVerifying) {
        [self verifyKeyCode:self.activeKeyCode silentAutoLaunch:YES];
    }
}

#pragma mark - Network Verification

- (void)verifyKeyCode:(NSString *)code silentAutoLaunch:(BOOL)silent {
    if (self.isVerifying) return;
    self.isVerifying = YES;
    self.activateButton.enabled = NO;
    [self.spinner startAnimating];

    NSString *deviceId = NXGetOrCreateDeviceID();
    NSURL *url = [NSURL URLWithString:kNXVerifyEndpoint];
    NSMutableURLRequest *req = [NSMutableURLRequest requestWithURL:url];
    req.HTTPMethod = @"POST";
    req.timeoutInterval = 12.0;
    [req setValue:@"application/json" forHTTPHeaderField:@"Content-Type"];

    NSDictionary *payload = @{
        @"key": code,
        @"device_id": deviceId
    };
    req.HTTPBody = [NSJSONSerialization dataWithJSONObject:payload options:0 error:nil];

    __weak typeof(self) weakSelf = self;
    [[[NSURLSession sharedSession] dataTaskWithRequest:req completionHandler:^(NSData *data, NSURLResponse *resp, NSError *err) {
        dispatch_async(dispatch_get_main_queue(), ^{
            __strong typeof(weakSelf) strongSelf = weakSelf;
            if (!strongSelf) return;

            strongSelf.isVerifying = NO;
            strongSelf.isReverifyTriggered = NO;
            strongSelf.activateButton.enabled = YES;
            [strongSelf.spinner stopAnimating];

            if (err || !data) {
                if (silent && strongSelf.isLicenseActive) return;
                [strongSelf setStatusMessage:@"Không kết nối được tới server xác thực. Vui lòng thử lại." color:NXDangerRed()];
                [strongSelf shakeCard];
                return;
            }

            NSDictionary *json = [NSJSONSerialization JSONObjectWithData:data options:0 error:nil];
            if (![json isKindOfClass:[NSDictionary class]]) {
                if (silent && strongSelf.isLicenseActive) return;
                [strongSelf setStatusMessage:@"Phản hồi server không hợp lệ." color:NXDangerRed()];
                [strongSelf shakeCard];
                return;
            }

            BOOL ok = [json[@"ok"] boolValue];
            NSString *status = [json[@"status"] isKindOfClass:[NSString class]] ? json[@"status"] : @"invalid";
            NSString *msg = [json[@"msg"] isKindOfClass:[NSString class]] ? json[@"msg"] : @"Key không hợp lệ.";

            if (ok && [status isEqualToString:@"valid"]) {
                NSString *canonKey = [json[@"key_code"] isKindOfClass:[NSString class]] ? json[@"key_code"] : code;
                NSString *kType = [json[@"key_type"] isKindOfClass:[NSString class]] ? [json[@"key_type"] uppercaseString] : @"KEY";
                BOOL isLife = [json[@"is_lifetime"] boolValue];
                NSTimeInterval remSec = [json[@"remaining_seconds"] doubleValue];
                NSTimeInterval srvUnix = [json[@"server_time"] doubleValue];
                NSString *srvVN = [json[@"server_time_vn"] isKindOfClass:[NSString class]] ? json[@"server_time_vn"] : @"";
                NSString *expVN = [json[@"expires_vn"] isKindOfClass:[NSString class]] ? json[@"expires_vn"] : (isLife ? @"Vĩnh viễn" : @"--");
                NSString *remHuman = [json[@"remaining_human"] isKindOfClass:[NSString class]] ? json[@"remaining_human"] : @"";

                NXSaveKey(canonKey);
                strongSelf.isLicenseActive = YES;
                strongSelf.activeKeyCode = canonKey;
                strongSelf.activeKeyType = kType;
                strongSelf.isLifetime = isLife;
                strongSelf.baseRemainingSeconds = MAX(0.0, remSec);
                strongSelf.baseServerUnix = srvUnix;
                strongSelf.fallbackServerTimeVN = srvVN;
                strongSelf.activeExpiresVN = expVN;
                strongSelf.anchorMonotonicTime = CACurrentMediaTime();

                strongSelf.infoKeyLabel.text = canonKey;
                strongSelf.infoTypeBadge.text = [NSString stringWithFormat:@"Gói %@ · %@", kType, isLife ? @"Vĩnh viễn" : (remHuman.length > 0 ? remHuman : @"Đang hoạt động")];
                strongSelf.infoDeviceValue.text = @"Đã khoá cố định 1/1 thiết bị";
                [strongSelf refreshInfoLabels];

                if (silent) {
                    // On silent auto-launch/re-check, keep floating pill visible without blocking user
                    if (strongSelf.cardShadowContainer.hidden) {
                        strongSelf.floatingPill.hidden = NO;
                    } else {
                        [strongSelf collapseToFloatingPill:YES];
                    }
                } else {
                    // Fresh activation: display exact date/time & duration card first!
                    [strongSelf showCardWithEntryState:NO];
                }
            } else {
                // Invalid, locked, expired, or device_mismatch
                NXClearSavedKey();
                strongSelf.isLicenseActive = NO;
                strongSelf.activeKeyCode = nil;
                [strongSelf setStatusMessage:msg color:NXDangerRed()];
                [strongSelf showCardWithEntryState:YES];
                [strongSelf shakeCard];
            }
        });
    }] resume];
}

@end

// =============================================================================
// Constructor & Window Bootstrapping (iOS 13–18 Scene-safe)
// =============================================================================
static NXKeyPassthroughWindow *gNXWindow = nil;

static UIWindowScene *NXFindActiveScene(void) {
    if (@available(iOS 13.0, *)) {
        UIWindowScene *fallback = nil;
        for (UIScene *scene in [UIApplication sharedApplication].connectedScenes) {
            if ([scene isKindOfClass:[UIWindowScene class]]) {
                UIWindowScene *ws = (UIWindowScene *)scene;
                if (ws.activationState == UISceneActivationStateForegroundActive) {
                    return ws;
                }
                if (!fallback) fallback = ws;
            }
        }
        return fallback;
    }
    return nil;
}

static void NXPresentKeyWindow(void) {
    if (gNXWindow != nil) return;

    UIWindowScene *scene = NXFindActiveScene();
    if (@available(iOS 13.0, *)) {
        if (scene) {
            gNXWindow = [[NXKeyPassthroughWindow alloc] initWithWindowScene:scene];
        }
    }
    if (!gNXWindow) {
        gNXWindow = [[NXKeyPassthroughWindow alloc] initWithFrame:[UIScreen mainScreen].bounds];
    }

    gNXWindow.windowLevel = UIWindowLevelAlert + 50;
    gNXWindow.backgroundColor = [UIColor clearColor];

    NXKeyRootViewController *vc = [[NXKeyRootViewController alloc] init];
    vc.hostWindow = gNXWindow;
    gNXWindow.rootViewController = vc;
    gNXWindow.hidden = NO;
    [gNXWindow makeKeyAndVisible];
}

__attribute__((constructor))
static void NXKeyAuthInit(void) {
    [[NSNotificationCenter defaultCenter] addObserverForName:UIApplicationDidFinishLaunchingNotification
                                                      object:nil
                                                       queue:[NSOperationQueue mainQueue]
                                                  usingBlock:^(NSNotification *note) {
        dispatch_after(dispatch_time(DISPATCH_TIME_NOW, (int64_t)(1.2 * NSEC_PER_SEC)), dispatch_get_main_queue(), ^{
            NXPresentKeyWindow();
        });
    }];
}
