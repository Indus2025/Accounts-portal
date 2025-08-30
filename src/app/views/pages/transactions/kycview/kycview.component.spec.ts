import { ComponentFixture, TestBed } from '@angular/core/testing';

import { KycviewComponent } from './kycview.component';

describe('KycviewComponent', () => {
  let component: KycviewComponent;
  let fixture: ComponentFixture<KycviewComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ KycviewComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(KycviewComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
